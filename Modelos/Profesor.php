<?php

class Profesor extends ModeloBase
{
    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.nombre, p.apellido, p.email, p.password_hash, p.activo,
                    p.rol_id, r.nombre AS rol_nombre, r.nivel_jerarquia AS rol_nivel
             FROM profesores p
             JOIN roles r ON r.id = p.rol_id
             WHERE p.email = ? AND p.activo = 1 LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function buscarPorId(int $id): ?array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT p.id, p.nombre, p.apellido, p.email, p.activo, p.creado_en,
                    p.rol_id, r.nombre AS rol_nombre, r.nivel_jerarquia AS rol_nivel
             FROM profesores p
             JOIN roles r ON r.id = p.rol_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function listarTodos(): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT p.id, p.nombre, p.apellido, p.email, p.activo, p.creado_en,
                    r.nombre AS rol_nombre, r.nivel_jerarquia AS rol_nivel
             FROM profesores p
             JOIN roles r ON r.id = p.rol_id
             ORDER BY r.nivel_jerarquia, p.apellido, p.nombre'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Solo usuarios con rol cuyo nombre incluye "profesor" o "docente". */
    public function primeroPorRol(int $rolId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, apellido FROM profesores WHERE rol_id = ? AND activo = 1 ORDER BY id LIMIT 1'
        );
        $stmt->execute([$rolId]);
        return $stmt->fetch() ?: null;
    }

    public function listarDocentes(): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT p.id, p.nombre, p.apellido, r.nombre AS rol_nombre
             FROM profesores p
             JOIN roles r ON r.id = p.rol_id
             WHERE p.activo = 1
               AND (LOWER(r.nombre) LIKE "%profesor%" OR LOWER(r.nombre) LIKE "%docente%")
             ORDER BY p.apellido, p.nombre'
        );
        $stmt->execute();
        $resultado = $stmt->fetchAll();
        // Si ningún rol coincide con el filtro, devuelve todos los activos
        if (empty($resultado)) {
            $stmt2 = $this->db->prepare(
                'SELECT p.id, p.nombre, p.apellido, r.nombre AS rol_nombre
                 FROM profesores p JOIN roles r ON r.id = p.rol_id
                 WHERE p.activo = 1 ORDER BY p.apellido, p.nombre'
            );
            $stmt2->execute();
            return $stmt2->fetchAll();
        }
        return $resultado;
    }

    public function listarConNivelMayorA(int $nivel): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT p.id, p.nombre, p.apellido, p.email, p.activo,
                    r.nombre AS rol_nombre, r.nivel_jerarquia AS rol_nivel
             FROM profesores p
             JOIN roles r ON r.id = p.rol_id
             WHERE r.nivel_jerarquia > ?
             ORDER BY r.nivel_jerarquia, p.apellido, p.nombre'
        );
        $stmt->execute([$nivel]);
        return $stmt->fetchAll();
    }

    public function crear(array $datos): int
    {
        $this->verificarPermiso();
        $hash = password_hash($datos['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare(
            'INSERT INTO profesores (nombre, apellido, email, password_hash, rol_id, activo)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$datos['nombre'], $datos['apellido'], $datos['email'], $hash, $datos['rol_id']]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, array $datos): void
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'UPDATE profesores SET nombre = ?, apellido = ?, email = ?, rol_id = ?, activo = ? WHERE id = ?'
        );
        $stmt->execute([$datos['nombre'], $datos['apellido'], $datos['email'], $datos['rol_id'], $datos['activo'] ?? 1, $id]);
    }

    public function actualizarPerfil(int $id, array $datos): void
    {
        $this->verificarPermiso($id);
        $stmt = $this->db->prepare(
            'UPDATE profesores SET nombre = ?, apellido = ?, email = ? WHERE id = ?'
        );
        $stmt->execute([$datos['nombre'], $datos['apellido'], $datos['email'], $id]);
    }

    public function cambiarPassword(int $id, string $nuevaPassword): void
    {
        $this->verificarPermiso($id);
        $hash = password_hash($nuevaPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare('UPDATE profesores SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

    public function emailExiste(string $email, ?int $excluirId = null): bool
    {
        $sql  = 'SELECT 1 FROM profesores WHERE email = ?';
        $args = [$email];
        if ($excluirId !== null) {
            $sql  .= ' AND id != ?';
            $args[] = $excluirId;
        }
        return (bool) $this->db->prepare($sql)->execute($args) && $this->db->prepare($sql)->execute($args);
    }

    public function verificarPasswordActual(int $id, string $password): bool
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM profesores WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $fila = $stmt->fetch();
        return $fila && password_verify($password, $fila['password_hash']);
    }
}
