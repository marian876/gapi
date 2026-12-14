<?php

/**
 * Cierre del año académico. No borra nada: el año que termina queda completo como historial
 * (cursos, alumnos, notas, etapas, anecdotario, aplazados…) y se consulta eligiendo ese año.
 *
 *   1. Respaldo: un ZIP con la base entera (SQL) y la carpeta uploads, para descargar.
 *   2. Año nuevo: se crea (si no existe) y, si no tiene cursos, se copian los del año activo
 *      con su especialidad y sus asignaciones de materias y profesores.
 *   3. Paso de grado: los alumnos se cargan de nuevo en el grado siguiente del año nuevo, con
 *      la misma sección y especialidad. Los del último grado egresan (no pasan).
 *   4. El año nuevo queda activo.
 */
class CierreAnio extends ModeloBase
{
    /** Archivo del respaldo (la raíz bloquea _backup_*.zip y .gitignore no lo sube). */
    public static function archivoRespaldo(int $anio): string
    {
        return dirname(__DIR__) . '/_backup_cierre_' . $anio . '.zip';
    }

    public function anioActivo(): ?array
    {
        $fila = $this->db->query('SELECT id, anio FROM anios_academicos WHERE activo = 1 LIMIT 1')->fetch();
        return $fila ? ['id' => (int)$fila['id'], 'anio' => (int)$fila['anio']] : null;
    }

    private function anioPorNumero(int $anio): ?int
    {
        $stmt = $this->db->prepare('SELECT id FROM anios_academicos WHERE anio = ? LIMIT 1');
        $stmt->execute([$anio]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    private function cursosDe(int $anioId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.nombre, c.grado_id, c.especialidad_id, c.seccion, g.nombre AS grado, g.orden,
                    e.nombre AS especialidad,
                    (SELECT COUNT(*) FROM alumnos a WHERE a.curso_id = c.id) AS alumnos
             FROM cursos c
             LEFT JOIN grados g ON g.id = c.grado_id
             LEFT JOIN especialidades e ON e.id = c.especialidad_id
             WHERE c.anio_academico_id = ?
             ORDER BY g.orden, e.nombre, c.seccion'
        );
        $stmt->execute([$anioId]);
        return $stmt->fetchAll();
    }

    /** Grado siguiente por orden (null = último grado: egresan). */
    private function gradoSiguiente(?int $gradoId): ?int
    {
        if (!$gradoId) return null;
        $stmt = $this->db->prepare(
            'SELECT g2.id FROM grados g1 JOIN grados g2 ON g2.orden > g1.orden AND g2.activo = 1
             WHERE g1.id = ? ORDER BY g2.orden LIMIT 1'
        );
        $stmt->execute([$gradoId]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    public static function nombreCurso(array $c): string
    {
        $partes = array_filter([(string)($c['grado'] ?? $c['nombre']), (string)($c['especialidad'] ?? ''), (string)($c['seccion'] ?? '')]);
        return implode(' · ', $partes);
    }

    /**
     * Qué pasa con cada curso del año activo.
     * accion: pasa (sus alumnos se cargan en el curso destino), egresa, sin_destino (no hay curso
     * del grado siguiente con esa sección y especialidad: sus alumnos no pasan).
     */
    public function plan(): array
    {
        $this->verificarPermiso();
        $activo = $this->anioActivo();
        if ($activo === null) throw new RuntimeException('No hay un año activo.');
        $nuevoId = $this->anioPorNumero($activo['anio'] + 1);
        $destinos = $nuevoId !== null ? $this->cursosDe($nuevoId) : [];
        $copiaCursos = $destinos === [];
        // Si el año nuevo todavía no tiene cursos, van a ser copias de los del año activo.
        if ($copiaCursos) $destinos = $this->cursosDe($activo['id']);
        $cursos = [];
        foreach ($this->cursosDe($activo['id']) as $c) {
            $siguiente = $this->gradoSiguiente($c['grado_id'] !== null ? (int)$c['grado_id'] : null);
            $fila = ['id' => (int)$c['id'], 'nombre' => self::nombreCurso($c), 'alumnos' => (int)$c['alumnos'],
                'accion' => 'egresa', 'destinoId' => null, 'destino' => null];
            if ($siguiente !== null) {
                $fila['accion'] = 'sin_destino';
                foreach ($destinos as $d) {
                    if ((int)$d['grado_id'] === $siguiente && (string)$d['seccion'] === (string)$c['seccion']
                        && (int)$d['especialidad_id'] === (int)$c['especialidad_id']) {
                        $fila['accion'] = 'pasa';
                        $fila['destinoId'] = $copiaCursos ? null : (int)$d['id'];
                        $fila['destino'] = self::nombreCurso($d);
                        break;
                    }
                }
            }
            $cursos[] = $fila;
        }
        return ['anio' => $activo['anio'], 'nuevo' => $activo['anio'] + 1, 'nuevoExiste' => $nuevoId !== null,
            'copiaCursos' => $copiaCursos, 'cursos' => $cursos];
    }

    // ── Respaldo ──────────────────────────────────────────────

    /** ZIP con la base (SQL) y la carpeta uploads. */
    public function armarRespaldo(): array
    {
        $this->verificarPermiso();
        if (!class_exists('ZipArchive')) throw new RuntimeException('El servidor no tiene ZipArchive para armar el respaldo.');
        @set_time_limit(0);
        $activo = $this->anioActivo();
        if ($activo === null) throw new RuntimeException('No hay un año activo.');
        $archivo = self::archivoRespaldo($activo['anio']);
        $tmp = $archivo . '.tmp';
        @unlink($tmp);
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('No se pudo crear el respaldo.');
        $sql = tempnam(sys_get_temp_dir(), 'gapi-sql-');
        $this->volcarBase($sql);
        $zip->addFile($sql, 'gapi-' . $activo['anio'] . '.sql');
        $raiz = dirname(__DIR__) . '/uploads';
        $archivos = 0;
        if (is_dir($raiz)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS)) as $f) {
                if (!$f->isFile()) continue;
                $zip->addFile($f->getPathname(), 'uploads/' . str_replace('\\', '/', substr($f->getPathname(), strlen($raiz) + 1)));
                $archivos++;
            }
        }
        if (!$zip->close()) throw new RuntimeException('No se pudo terminar el respaldo.');
        @unlink($sql);
        rename($tmp, $archivo);
        return ['archivo' => $archivo, 'tamano' => filesize($archivo), 'archivos' => $archivos];
    }

    /** Volcado SQL de todas las tablas (estructura y datos), restaurable con mysql < archivo. */
    private function volcarBase(string $destino): void
    {
        $out = fopen($destino, 'wb');
        fwrite($out, "-- Respaldo de GAPI · " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");
        foreach ($this->db->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$tabla, $tipo]) {
            if ($tipo !== 'BASE TABLE') continue;
            $crear = $this->db->query('SHOW CREATE TABLE `' . str_replace('`', '``', $tabla) . '`')->fetch(PDO::FETCH_NUM)[1];
            fwrite($out, "DROP TABLE IF EXISTS `{$tabla}`;\n{$crear};\n");
            for ($desde = 0; ; $desde += 500) {
                $filas = $this->db->query('SELECT * FROM `' . str_replace('`', '``', $tabla) . "` LIMIT 500 OFFSET {$desde}")->fetchAll(PDO::FETCH_ASSOC);
                if ($filas === []) break;
                $columnas = '`' . implode('`,`', array_keys($filas[0])) . '`';
                $valores = [];
                foreach ($filas as $fila) {
                    $valores[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $this->db->quote((string)$v), $fila)) . ')';
                }
                fwrite($out, "INSERT INTO `{$tabla}` ({$columnas}) VALUES\n" . implode(",\n", $valores) . ";\n");
                if (count($filas) < 500) break;
            }
            fwrite($out, "\n");
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($out);
    }

    // ── Cierre ────────────────────────────────────────────────

    /** @return array{anio:int,nuevo:int,cursos:int,pasaron:int,egresaron:int,sinDestino:int} */
    public function cerrar(int $confirmacion): array
    {
        $this->verificarPermiso();
        $plan = $this->plan();
        $anio = $plan['anio'];
        if ($confirmacion !== $anio + 1) throw new RuntimeException('Para confirmar, escribí ' . ($anio + 1) . '.');
        $activo = $this->anioActivo();
        $db = $this->db;
        $db->beginTransaction();
        try {
            $nuevoId = $this->anioPorNumero($anio + 1);
            if ($nuevoId === null) {
                $db->prepare('INSERT INTO anios_academicos (anio, activo) VALUES (?, 0)')->execute([$anio + 1]);
                $nuevoId = (int)$db->lastInsertId();
            }
            $copiados = 0;
            if ($plan['copiaCursos']) {
                $copia = $db->prepare(
                    'INSERT INTO cursos (nombre, ciclo, grado_id, anio_academico_id, especialidad_id, seccion, activo)
                     SELECT nombre, ciclo, grado_id, ?, especialidad_id, seccion, activo FROM cursos WHERE anio_academico_id = ?'
                );
                $copia->execute([$nuevoId, $activo['id']]);
                $copiados = $copia->rowCount();
                $db->prepare(
                    'INSERT IGNORE INTO materia_curso (materia_id, curso_id, profesor_id)
                     SELECT mc.materia_id, c_new.id, mc.profesor_id
                     FROM materia_curso mc
                     JOIN cursos c_orig ON c_orig.id = mc.curso_id AND c_orig.anio_academico_id = ?
                     JOIN cursos c_new  ON c_new.anio_academico_id = ? AND c_new.grado_id <=> c_orig.grado_id
                                       AND c_new.seccion = c_orig.seccion AND c_new.especialidad_id <=> c_orig.especialidad_id'
                )->execute([$activo['id'], $nuevoId]);
            }
            // Destinos ya con los cursos del año nuevo.
            $destinos = $this->cursosDe($nuevoId);
            $pasaron = 0; $egresaron = 0; $sinDestino = 0;
            $existe = $db->prepare('SELECT 1 FROM alumnos WHERE curso_id = ? AND (email = ? OR (email IS NULL AND nombre_completo = ?)) LIMIT 1');
            $inserta = $db->prepare('INSERT INTO alumnos (nombre_completo, nombre_registro, email, curso_id) VALUES (?, ?, ?, ?)');
            $alumnos = $db->prepare('SELECT nombre_completo, nombre_registro, email FROM alumnos WHERE curso_id = ? ORDER BY id');
            foreach ($this->cursosDe($activo['id']) as $c) {
                $alumnos->execute([(int)$c['id']]);
                $lista = $alumnos->fetchAll();
                $siguiente = $this->gradoSiguiente($c['grado_id'] !== null ? (int)$c['grado_id'] : null);
                if ($siguiente === null) { $egresaron += count($lista); continue; }
                $destino = null;
                foreach ($destinos as $d) {
                    if ((int)$d['grado_id'] === $siguiente && (string)$d['seccion'] === (string)$c['seccion']
                        && (int)$d['especialidad_id'] === (int)$c['especialidad_id']) { $destino = (int)$d['id']; break; }
                }
                if ($destino === null) { $sinDestino += count($lista); continue; }
                foreach ($lista as $a) {
                    $existe->execute([$destino, $a['email'], $a['nombre_completo']]);
                    if ($existe->fetchColumn()) continue;
                    $inserta->execute([$a['nombre_completo'], $a['nombre_registro'], $a['email'], $destino]);
                    $pasaron++;
                }
            }
            $db->exec('UPDATE anios_academicos SET activo = 0');
            $db->prepare('UPDATE anios_academicos SET activo = 1 WHERE id = ?')->execute([$nuevoId]);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        @unlink(self::archivoRespaldo($anio));
        return ['anio' => $anio, 'nuevo' => $anio + 1, 'cursos' => $copiados, 'pasaron' => $pasaron,
            'egresaron' => $egresaron, 'sinDestino' => $sinDestino];
    }
}
