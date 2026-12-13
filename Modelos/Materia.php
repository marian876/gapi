<?php

class Materia extends ModeloBase
{
    public function listarTodas(): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT m.id, m.nombre, m.ciclo, m.porcentaje_umbral_aprobacion,
                    m.especialidad_id, e.nombre AS especialidad_nombre
             FROM materias m
             LEFT JOIN especialidades e ON e.id = m.especialidad_id
             ORDER BY m.ciclo, m.nombre'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listarPorProfesor(int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        $stmt = $this->db->prepare(
            'SELECT DISTINCT m.id, m.nombre, m.ciclo, m.porcentaje_umbral_aprobacion
             FROM materias m
             JOIN materia_curso mc ON mc.materia_id = m.id
             WHERE mc.profesor_id = ?
             ORDER BY m.nombre'
        );
        $stmt->execute([$profesorId]);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT m.id, m.nombre, m.ciclo, m.porcentaje_umbral_aprobacion,
                    m.especialidad_id, e.nombre AS especialidad_nombre
             FROM materias m
             LEFT JOIN especialidades e ON e.id = m.especialidad_id
             WHERE m.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $datos): int
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'INSERT INTO materias (nombre, ciclo, especialidad_id, porcentaje_umbral_aprobacion)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $datos['nombre'],
            $datos['ciclo'],
            $datos['especialidad_id'] ? (int) $datos['especialidad_id'] : null,
            $datos['porcentaje_umbral_aprobacion'] ?? 70.00,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'UPDATE materias
             SET nombre = ?, ciclo = ?, especialidad_id = ?, porcentaje_umbral_aprobacion = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $datos['nombre'],
            $datos['ciclo'],
            $datos['especialidad_id'] ? (int) $datos['especialidad_id'] : null,
            $datos['porcentaje_umbral_aprobacion'] ?? 70.00,
            $id,
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->verificarPermiso();
        $this->db->prepare('DELETE FROM materias WHERE id = ?')->execute([$id]);
    }
}
