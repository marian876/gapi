<?php

class Rol extends ModeloBase
{
    public function listarTodos(bool $soloActivos = true): array
    {
        $this->verificarPermiso();
        $where = $soloActivos ? 'WHERE activo = 1' : '';
        return $this->db->query(
            "SELECT id, nombre, descripcion, nivel_jerarquia, activo FROM roles $where ORDER BY nivel_jerarquia"
        )->fetchAll();
    }

    /** Sin verificación de sesión — solo para el formulario público de registro. */
    public function listarActivosPublico(): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, descripcion, nivel_jerarquia FROM roles WHERE activo = 1 ORDER BY nivel_jerarquia'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare('SELECT id, nombre, descripcion, nivel_jerarquia, activo FROM roles WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function crear(array $datos): int
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'INSERT INTO roles (nombre, descripcion, nivel_jerarquia, activo) VALUES (?, ?, ?, 1)'
        );
        $stmt->execute([$datos['nombre'], $datos['descripcion'] ?? null, $datos['nivel_jerarquia']]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'UPDATE roles SET nombre = ?, descripcion = ?, nivel_jerarquia = ?, activo = ? WHERE id = ?'
        );
        $stmt->execute([$datos['nombre'], $datos['descripcion'] ?? null, $datos['nivel_jerarquia'], $datos['activo'] ?? 1, $id]);
    }

    public function listarPermisos(int $rolId): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT p.id, p.clave, p.descripcion, p.modulo,
                    IF(rp.permiso_id IS NOT NULL, 1, 0) AS tiene
             FROM permisos p
             LEFT JOIN rol_permisos rp ON rp.permiso_id = p.id AND rp.rol_id = ?
             ORDER BY p.modulo, p.clave'
        );
        $stmt->execute([$rolId]);
        return $stmt->fetchAll();
    }

    public function actualizarPermisos(int $rolId, array $permisoIds): void
    {
        $this->verificarPermiso();
        $this->db->prepare('DELETE FROM rol_permisos WHERE rol_id = ?')->execute([$rolId]);
        if ($permisoIds) {
            $stmt = $this->db->prepare('INSERT INTO rol_permisos (rol_id, permiso_id) VALUES (?, ?)');
            foreach ($permisoIds as $pid) {
                $stmt->execute([$rolId, (int)$pid]);
            }
        }
    }

    public function clavesPermisoPorRolId(int $rolId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.clave FROM permisos p
             JOIN rol_permisos rp ON rp.permiso_id = p.id
             WHERE rp.rol_id = ?'
        );
        $stmt->execute([$rolId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
