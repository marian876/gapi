<?php

class Grado extends ModeloBase
{
    public function listarTodos(bool $soloActivos = true): array
    {
        $this->verificarPermiso();
        $where = $soloActivos ? 'WHERE activo = 1' : '';
        return $this->db->query(
            "SELECT id, nombre, ciclo, orden, activo FROM grados $where ORDER BY orden, nombre"
        )->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare('SELECT id, nombre, ciclo, orden, activo FROM grados WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $datos): int
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare('INSERT INTO grados (nombre, ciclo, orden) VALUES (?, ?, ?)');
        $stmt->execute([$datos['nombre'], $datos['ciclo'], $datos['orden'] ?? 0]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'UPDATE grados SET nombre = ?, ciclo = ?, orden = ?, activo = ? WHERE id = ?'
        );
        $stmt->execute([$datos['nombre'], $datos['ciclo'], $datos['orden'], $datos['activo'] ?? 1, $id]);
    }
}
