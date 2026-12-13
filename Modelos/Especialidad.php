<?php

class Especialidad extends ModeloBase
{
    public function listarTodas(bool $soloActivas = true): array
    {
        $this->verificarPermiso();
        $where = $soloActivas ? 'WHERE activo = 1' : '';
        return $this->db->query(
            "SELECT id, nombre, descripcion, activo FROM especialidades $where ORDER BY nombre"
        )->fetchAll();
    }

    /** Sin verificación de sesión — para formularios públicos y dropdowns. */
    public function listarActivasPublico(): array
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
}
