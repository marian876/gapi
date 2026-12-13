<?php

class Bachillerato extends ModeloBase
{
    /** Lista todos, con columna `en_uso` (cantidad de cursos + materias que lo referencian). */
    public function listarTodos(bool $soloActivos = true): array
    {
        $this->verificarPermiso();
        $where = $soloActivos ? 'WHERE e.activo = 1' : '';
        return $this->db->query(
            "SELECT e.id, e.nombre, e.descripcion, e.activo,
                    (SELECT COUNT(*) FROM cursos    WHERE especialidad_id = e.id) +
                    (SELECT COUNT(*) FROM materias  WHERE especialidad_id = e.id) AS en_uso
             FROM especialidades e
             $where
             ORDER BY e.nombre"
        )->fetchAll();
    }

    public function listarActivosPublico(): array
    {
        return $this->db->query(
            'SELECT id, nombre, descripcion FROM especialidades WHERE activo = 1 ORDER BY nombre'
        )->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT id, nombre, descripcion, activo FROM especialidades WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $datos): int
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'INSERT INTO especialidades (nombre, descripcion) VALUES (?, ?)'
        );
        $stmt->execute([$datos['nombre'], $datos['descripcion'] ?? null]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'UPDATE especialidades SET nombre = ?, descripcion = ?, activo = ? WHERE id = ?'
        );
        $stmt->execute([$datos['nombre'], $datos['descripcion'] ?? null, $datos['activo'] ?? 1, $id]);
    }

    /** Elimina solo si no está en uso. Lanza excepción si está referenciado. */
    public function eliminar(int $id): void
    {
        $this->verificarPermiso();

        $stmt = $this->db->prepare(
            'SELECT (SELECT COUNT(*) FROM cursos   WHERE especialidad_id = ?) +
                    (SELECT COUNT(*) FROM materias WHERE especialidad_id = ?) AS en_uso'
        );
        $stmt->execute([$id, $id]);
        $enUso = (int) $stmt->fetchColumn();

        if ($enUso > 0) {
            throw new \RuntimeException('El bachillerato está en uso y no puede eliminarse.');
        }

        $this->db->prepare('DELETE FROM especialidades WHERE id = ?')->execute([$id]);
    }

    public function toggleActivo(int $id): void
    {
        $this->verificarPermiso();
        $this->db->prepare(
            'UPDATE especialidades SET activo = NOT activo WHERE id = ?'
        )->execute([$id]);
    }
}
