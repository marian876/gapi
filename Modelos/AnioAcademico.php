<?php

class AnioAcademico extends ModeloBase
{
    public function listarTodos(): array
    {
        $this->verificarPermiso();
        return $this->db->query(
            'SELECT id, anio, activo FROM anios_academicos ORDER BY anio DESC'
        )->fetchAll();
    }

    public function obtenerActivo(): ?array
    {
        $stmt = $this->db->query('SELECT id, anio, activo FROM anios_academicos WHERE activo = 1 LIMIT 1');
        return $stmt->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, anio, activo FROM anios_academicos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(int $anio): int
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare('INSERT INTO anios_academicos (anio, activo) VALUES (?, 0)');
        $stmt->execute([$anio]);
        return (int) $this->db->lastInsertId();
    }

    public function activar(int $id): void
    {
        $this->verificarPermiso();
        $this->db->exec('UPDATE anios_academicos SET activo = 0');
        $stmt = $this->db->prepare('UPDATE anios_academicos SET activo = 1 WHERE id = ?');
        $stmt->execute([$id]);
    }

    /** Copia cursos (y opcionalmente asignaciones) de un año al otro. */
    public function copiarDesde(int $origenId, int $destinoId, bool $conAsignaciones = true): int
    {
        $this->verificarPermiso();
        $this->db->beginTransaction();
        try {
            // Copiar cursos (grado + sección)
            $stmt = $this->db->prepare(
                'INSERT INTO cursos (nombre, ciclo, grado_id, anio_academico_id, seccion, activo)
                 SELECT nombre, ciclo, grado_id, ?, seccion, activo
                 FROM cursos WHERE anio_academico_id = ?'
            );
            $stmt->execute([$destinoId, $origenId]);
            $copiados = $stmt->rowCount();

            if ($conAsignaciones && $copiados > 0) {
                // Copiar asignaciones materia → profesor para los nuevos cursos
                $this->db->prepare(
                    'INSERT IGNORE INTO materia_curso (materia_id, curso_id, profesor_id)
                     SELECT mc.materia_id, c_new.id, mc.profesor_id
                     FROM materia_curso mc
                     JOIN cursos c_orig ON c_orig.id = mc.curso_id AND c_orig.anio_academico_id = ?
                     JOIN cursos c_new  ON c_new.grado_id = c_orig.grado_id
                                      AND c_new.seccion   = c_orig.seccion
                                      AND c_new.anio_academico_id = ?'
                )->execute([$origenId, $destinoId]);
            }

            $this->db->commit();
            return $copiados;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
