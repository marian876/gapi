<?php

class Curso extends ModeloBase
{
    /** Lista básica compatible con M1 (sin filtro de año). */
    public function listarTodos(): array
    {
        $this->verificarPermiso();
        return $this->db->query('SELECT id, nombre, ciclo FROM cursos ORDER BY nombre')->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT c.id, c.nombre, c.ciclo, c.seccion, c.activo,
                    c.grado_id, c.anio_academico_id, c.especialidad_id,
                    g.nombre  AS grado_nombre, g.ciclo AS grado_ciclo, g.orden AS grado_orden,
                    aa.anio   AS anio,
                    e.nombre  AS especialidad_nombre
             FROM cursos c
             LEFT JOIN grados           g  ON g.id  = c.grado_id
             LEFT JOIN anios_academicos aa ON aa.id = c.anio_academico_id
             LEFT JOIN especialidades   e  ON e.id  = c.especialidad_id
             WHERE c.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Cursos de un año agrupados por ciclo → grado.
     * Cada curso incluye especialidad_id y especialidad_nombre (NULL para EEB).
     */
    public function listarPorAnio(int $anioId): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT c.id, c.seccion, c.activo, c.especialidad_id,
                    g.id   AS grado_id,    g.nombre AS grado_nombre,
                    g.ciclo,               g.orden  AS grado_orden,
                    e.nombre AS especialidad_nombre,
                    mc.id  AS asig_id,     mc.materia_id, mc.profesor_id,
                    m.nombre AS materia_nombre,
                    CONCAT(p.apellido, \', \', p.nombre) AS profesor_nombre
             FROM cursos c
             JOIN  grados           g  ON g.id  = c.grado_id
             LEFT JOIN especialidades   e  ON e.id  = c.especialidad_id
             LEFT JOIN materia_curso mc ON mc.curso_id   = c.id
             LEFT JOIN materias      m  ON m.id          = mc.materia_id
             LEFT JOIN profesores    p  ON p.id          = mc.profesor_id
             WHERE c.anio_academico_id = ?
             ORDER BY g.orden, g.nombre, e.nombre, c.seccion, m.nombre'
        );
        $stmt->execute([$anioId]);
        $filas = $stmt->fetchAll();

        $estructura = [];
        foreach ($filas as $f) {
            $ciclo   = $f['ciclo'];
            $gradoId = $f['grado_id'];
            $cursoId = $f['id'];

            $estructura[$ciclo]                 ??= [];
            $estructura[$ciclo][$gradoId]       ??= [
                'id'     => $gradoId,
                'nombre' => $f['grado_nombre'],
                'orden'  => $f['grado_orden'],
                'cursos' => [],
            ];
            $estructura[$ciclo][$gradoId]['cursos'][$cursoId] ??= [
                'id'                  => $cursoId,
                'seccion'             => $f['seccion'],
                'activo'              => $f['activo'],
                'especialidad_id'     => $f['especialidad_id'],
                'especialidad_nombre' => $f['especialidad_nombre'],
                'asignaciones'        => [],
            ];
            if ($f['asig_id']) {
                $estructura[$ciclo][$gradoId]['cursos'][$cursoId]['asignaciones'][] = [
                    'id'              => $f['asig_id'],
                    'materia_id'      => $f['materia_id'],
                    'materia_nombre'  => $f['materia_nombre'],
                    'profesor_id'     => $f['profesor_id'],
                    'profesor_nombre' => $f['profesor_nombre'],
                ];
            }
        }
        return $estructura;
    }

    /** Todas las asignaciones (materia_curso) de un año con detalle e indicador de uso. */
    public function listarAsignacionesPorAnio(int $anioId, int $profesorId = 0): array
    {
        $this->verificarPermiso();
        $sql = 'SELECT mc.id, mc.curso_id, mc.materia_id, mc.profesor_id,
                       mc.activo,
                       c.seccion, c.especialidad_id,
                       g.id AS grado_id, g.nombre AS grado_nombre, g.ciclo, g.orden AS grado_orden,
                       e.nombre AS especialidad_nombre,
                       m.nombre AS materia_nombre,
                       CONCAT(p.apellido, ", ", p.nombre) AS profesor_nombre,
                       (SELECT COUNT(*) FROM etapas et WHERE et.materia_curso_id = mc.id) AS en_uso,
                       (SELECT MAX(ca.fecha_actualizacion)
                        FROM calificaciones ca
                        JOIN tareas t  ON t.id  = ca.tarea_id
                        JOIN etapas et ON et.id = t.etapa_id
                        WHERE et.materia_curso_id = mc.id) AS ultima_actualizacion
                FROM materia_curso mc
                JOIN cursos      c  ON c.id  = mc.curso_id
                JOIN grados      g  ON g.id  = c.grado_id
                JOIN materias    m  ON m.id  = mc.materia_id
                JOIN profesores  p  ON p.id  = mc.profesor_id
                LEFT JOIN especialidades e ON e.id = c.especialidad_id
                WHERE c.anio_academico_id = ?';
        $params = [$anioId];
        if ($profesorId > 0) {
            $sql .= ' AND mc.profesor_id = ?';
            $params[] = $profesorId;
        }
        $sql .= ' ORDER BY g.orden, g.nombre, e.nombre, c.seccion, m.nombre';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function buscarAsignacionPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT mc.id, mc.curso_id, mc.materia_id, mc.profesor_id, mc.activo,
                    c.seccion, c.anio_academico_id,
                    g.nombre AS grado_nombre, g.ciclo, g.orden AS grado_orden,
                    e.nombre AS especialidad_nombre,
                    m.nombre AS materia_nombre,
                    aa.anio,
                    CONCAT(p.apellido, ", ", p.nombre) AS profesor_nombre
             FROM materia_curso mc
             JOIN cursos      c  ON c.id  = mc.curso_id
             JOIN grados      g  ON g.id  = c.grado_id
             JOIN materias    m  ON m.id  = mc.materia_id
             JOIN profesores  p  ON p.id  = mc.profesor_id
             LEFT JOIN especialidades   e  ON e.id = c.especialidad_id
             LEFT JOIN anios_academicos aa ON aa.id = c.anio_academico_id
             WHERE mc.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function actualizarAsignacion(int $id, int $materiaId, int $profesorId): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'UPDATE materia_curso SET materia_id = ?, profesor_id = ? WHERE id = ?'
        );
        $stmt->execute([$materiaId, $profesorId, $id]);
    }

    public function toggleActivoAsignacion(int $id): void
    {
        $this->verificarPermiso();
        $this->db->prepare('UPDATE materia_curso SET activo = NOT activo WHERE id = ?')->execute([$id]);
    }

    /** Lista simple de secciones de un año para el selector del formulario. */
    public function listarSeccionesPorAnio(int $anioId): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT c.id, c.seccion, c.especialidad_id,
                    g.nombre AS grado_nombre, g.ciclo, g.orden AS grado_orden,
                    e.nombre AS especialidad_nombre
             FROM cursos c
             JOIN grados g ON g.id = c.grado_id
             LEFT JOIN especialidades e ON e.id = c.especialidad_id
             WHERE c.anio_academico_id = ? AND c.activo = 1
             ORDER BY g.orden, g.nombre, e.nombre, c.seccion'
        );
        $stmt->execute([$anioId]);
        return $stmt->fetchAll();
    }

    public function existeSeccion(int $anioId, int $gradoId, ?int $especialidadId, string $seccion, ?int $excluirId = null): bool
    {
        if ($especialidadId) {
            $sql = 'SELECT 1 FROM cursos WHERE anio_academico_id=? AND grado_id=? AND especialidad_id=? AND seccion=?';
            $params = [$anioId, $gradoId, $especialidadId, strtoupper($seccion)];
        } else {
            $sql = 'SELECT 1 FROM cursos WHERE anio_academico_id=? AND grado_id=? AND especialidad_id IS NULL AND seccion=?';
            $params = [$anioId, $gradoId, strtoupper($seccion)];
        }
        if ($excluirId) { $sql .= ' AND id != ?'; $params[] = $excluirId; }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetch();
    }

    public function crear(array $datos): int
    {
        $this->verificarPermiso();
        $especialidadId = $datos['especialidad_id'] ? (int) $datos['especialidad_id'] : null;
        $nombreCurso    = trim(($datos['grado_nombre'] ?? '') . ' ' . ($datos['especialidad_sufijo'] ?? '') . ' ' . ($datos['seccion'] ?? ''));
        $stmt = $this->db->prepare(
            'INSERT INTO cursos (nombre, ciclo, grado_id, anio_academico_id, especialidad_id, seccion, activo)
             VALUES (?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            $nombreCurso,
            $datos['ciclo'],
            (int) $datos['grado_id'],
            (int) $datos['anio_academico_id'],
            $especialidadId,
            strtoupper(trim($datos['seccion'])),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->verificarPermiso();
        $especialidadId = $datos['especialidad_id'] ? (int) $datos['especialidad_id'] : null;
        $seccion        = strtoupper(trim($datos['seccion']));
        // Reconstruye el nombre legible: "1° Grado A" o "1° Curso Informática A"
        $stmt = $this->db->prepare(
            'UPDATE cursos c
             LEFT JOIN especialidades e ON e.id = ?
             JOIN  grados g ON g.id = c.grado_id
             SET c.seccion = ?,
                 c.especialidad_id = ?,
                 c.nombre = TRIM(CONCAT(g.nombre, IF(e.nombre IS NOT NULL, CONCAT(\' \', e.nombre), \'\'), \' \', ?))
             WHERE c.id = ?'
        );
        $stmt->execute([$especialidadId, $seccion, $especialidadId, $seccion, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->verificarPermiso();
        $this->db->prepare('DELETE FROM materia_curso WHERE curso_id = ?')->execute([$id]);
        $this->db->prepare('DELETE FROM cursos WHERE id = ?')->execute([$id]);
    }

    public function obtenerAsignaciones(int $cursoId): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT mc.id, mc.materia_id, mc.profesor_id,
                    m.nombre AS materia_nombre,
                    CONCAT(p.apellido, \', \', p.nombre) AS profesor_nombre
             FROM materia_curso mc
             JOIN materias   m ON m.id = mc.materia_id
             JOIN profesores p ON p.id = mc.profesor_id
             WHERE mc.curso_id = ?
             ORDER BY m.nombre'
        );
        $stmt->execute([$cursoId]);
        return $stmt->fetchAll();
    }

    public function crearAsignacion(int $cursoId, int $materiaId, int $profesorId): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'INSERT INTO materia_curso (materia_id, curso_id, profesor_id) VALUES (?, ?, ?)'
        );
        $stmt->execute([$materiaId, $cursoId, $profesorId]);
    }

    public function eliminarAsignacion(int $asignacionId): void
    {
        $this->verificarPermiso();
        $this->db->prepare('DELETE FROM materia_curso WHERE id = ?')->execute([$asignacionId]);
    }
}
