<?php

/**
 * Lo único que un alumno puede leer de GAPI: sus propios puntos.
 * Las consultas nunca traen la nota (1 a 5), la nota final, exámenes, responsabilidad,
 * integración, observaciones, comentarios ni anotaciones. Si se agrega un campo acá,
 * el alumno lo ve.
 */
class PuntajesAlumno extends ModeloBase
{
    /**
     * Fichas del alumno en el año activo, reconocidas por su correo de EduMeg.
     * Si el correo es ambiguo (repetido en un curso o con nombres distintos) no devuelve
     * ninguna, para no mostrar puntajes de otra persona.
     */
    public function fichasPorCorreo(string $correo): array
    {
        $correo = trim($correo);
        if ($correo === '') return [];
        $stmt = $this->db->prepare(
            "SELECT a.id, a.curso_id, a.nombre_completo, c.seccion, g.nombre AS grado_nombre,
                    e.nombre AS especialidad_nombre
             FROM alumnos a
             JOIN cursos c            ON c.id  = a.curso_id
             JOIN anios_academicos aa ON aa.id = c.anio_academico_id AND aa.activo = 1
             LEFT JOIN grados g         ON g.id = c.grado_id
             LEFT JOIN especialidades e ON e.id = c.especialidad_id
             WHERE LOWER(TRIM(a.email)) = LOWER(?)
             ORDER BY a.id"
        );
        $stmt->execute([$correo]);
        $fichas = $stmt->fetchAll();

        $nombres = array_unique(array_map(fn($f) => self::nombreComparable($f['nombre_completo']), $fichas));
        $cursos  = array_unique(array_column($fichas, 'curso_id'));
        return count($nombres) > 1 || count($cursos) !== count($fichas) ? [] : $fichas;
    }

    /** Materias de esas fichas con puntos por trabajo y total por etapa (1 y 2). */
    public function materias(array $fichas): array
    {
        $materias = [];
        foreach ($fichas as $ficha) {
            $alumnoId = (int)$ficha['id'];
            $stmt = $this->db->prepare(
                "SELECT mc.id AS mc_id, m.nombre AS materia, et.id AS etapa_id,
                        DENSE_RANK() OVER (PARTITION BY mc.id ORDER BY et.orden, et.id) AS etapa_num,
                        re.puntaje_total, (re.nota IS NOT NULL) AS total_calculado
                 FROM materia_curso mc
                 JOIN materias m ON m.id = mc.materia_id
                 JOIN etapas et  ON et.materia_curso_id = mc.id
                 LEFT JOIN resultado_etapa re ON re.etapa_id = et.id AND re.alumno_id = ?
                 WHERE mc.curso_id = ? AND mc.activo = 1
                 ORDER BY m.nombre, mc.id, et.orden, et.id"
            );
            $stmt->execute([$alumnoId, (int)$ficha['curso_id']]);
            $trabajos = $this->trabajosPorEtapa($alumnoId, (int)$ficha['curso_id']);
            foreach ($stmt->fetchAll() as $f) {
                $lista = $trabajos[(int)$f['etapa_id']] ?? [];
                $materias[(int)$f['mc_id']]['materia'] = $f['materia'];
                $materias[(int)$f['mc_id']]['etapas'][(int)$f['etapa_num']] = self::resumirEtapa(
                    $lista,
                    $f['total_calculado'] ? (float)$f['puntaje_total'] : null
                );
            }
        }
        return array_values($materias);
    }

    private function trabajosPorEtapa(int $alumnoId, int $cursoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.etapa_id, t.nombre, t.puntaje_maximo, t.fecha_entrega,
                    (t.categoria <> '' AND t.cuenta_puntaje = 1) AS suma, cal.puntos_obtenidos
             FROM tareas t
             JOIN etapas et        ON et.id = t.etapa_id
             JOIN materia_curso mc ON mc.id = et.materia_curso_id
             LEFT JOIN calificaciones cal ON cal.tarea_id = t.id AND cal.alumno_id = ?
             WHERE mc.curso_id = ? AND mc.activo = 1
             ORDER BY t.fecha_entrega, (t.nombre + 0), t.nombre, t.id"
        );
        $stmt->execute([$alumnoId, $cursoId]);
        $porEtapa = [];
        foreach ($stmt->fetchAll() as $t) {
            $porEtapa[(int)$t['etapa_id']][] = [
                'nombre' => $t['nombre'],
                'puntos' => $t['puntos_obtenidos'] === null ? null : (float)$t['puntos_obtenidos'],
                'maximo' => (float)$t['puntaje_maximo'],
                'fecha'  => $t['fecha_entrega'],
                'suma'   => (bool)$t['suma'],
            ];
        }
        return $porEtapa;
    }

    /**
     * Mismo criterio que la planilla: vale el total guardado (el docente puede haberlo ajustado)
     * y se topa en el máximo. Si todavía no hay total guardado, se suman los trabajos.
     */
    public static function resumirEtapa(array $trabajos, ?float $totalGuardado): array
    {
        $suman    = array_filter($trabajos, fn($t) => $t['suma']);
        $maximo   = (float)array_sum(array_column($suman, 'maximo'));
        $cargados = count(array_filter($trabajos, fn($t) => $t['puntos'] !== null));
        $total    = $totalGuardado ?? (float)array_sum(array_column($suman, 'puntos'));
        return [
            'trabajos' => $trabajos,
            'cargados' => $cargados,
            'maximo'   => $maximo,
            'total'    => $cargados > 0 || (float)$totalGuardado > 0 ? min($total, $maximo) : null,
        ];
    }

    /** Sin tildes, mayúsculas, comas ni orden: "Pérez, Ana" = "Ana Perez". */
    private static function nombreComparable(string $nombre): string
    {
        $n = strtr(mb_strtolower($nombre, 'UTF-8'), ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']);
        $palabras = preg_split('/[^a-z0-9]+/', $n, -1, PREG_SPLIT_NO_EMPTY);
        sort($palabras);
        return implode(' ', $palabras);
    }
}
