<?php

class SolicitudCuenta extends ModeloBase
{
    public function crear(array $datos): int
    {
        $hash = password_hash($datos['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $this->db->prepare(
            'INSERT INTO solicitudes_cuenta (nombre, apellido, email, password_hash, rol_id)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$datos['nombre'], $datos['apellido'], $datos['email'], $hash, $datos['rol_id']]);
        return (int) $this->db->lastInsertId();
    }

    public function emailTieneSolicitudPendiente(string $email): bool
    {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM solicitudes_cuenta WHERE email = ? AND estado = 'pendiente' LIMIT 1"
        );
        $stmt->execute([$email]);
        return (bool) $stmt->fetch();
    }

    public function emailYaRegistrado(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM profesores WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return (bool) $stmt->fetch();
    }

    /** Solicitudes que el usuario en sesión puede revisar (rol solicitado > su nivel). */
    public function listarParaRevisor(int $nivelRevisor): array
    {
        $this->verificarPermiso();
        $stmt = $this->db->prepare(
            'SELECT sc.id, sc.nombre, sc.apellido, sc.email, sc.estado,
                    sc.fecha_solicitud, sc.fecha_revision, sc.motivo_rechazo,
                    r.nombre AS rol_nombre, r.nivel_jerarquia,
                    p.nombre AS revisor_nombre, p.apellido AS revisor_apellido
             FROM solicitudes_cuenta sc
             JOIN roles r ON r.id = sc.rol_id
             LEFT JOIN profesores p ON p.id = sc.revisado_por
             WHERE r.nivel_jerarquia > ?
             ORDER BY FIELD(sc.estado,"pendiente","rechazada","aprobada"), sc.fecha_solicitud DESC'
        );
        $stmt->execute([$nivelRevisor]);
        return $stmt->fetchAll();
    }

    public function contarPendientesParaRevisor(int $nivelRevisor): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM solicitudes_cuenta sc
             JOIN roles r ON r.id = sc.rol_id
             WHERE r.nivel_jerarquia > ? AND sc.estado = 'pendiente'"
        );
        $stmt->execute([$nivelRevisor]);
        return (int) $stmt->fetchColumn();
    }

    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT sc.*, r.nombre AS rol_nombre, r.nivel_jerarquia
             FROM solicitudes_cuenta sc
             JOIN roles r ON r.id = sc.rol_id
             WHERE sc.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function aprobar(int $id, int $revisorId): void
    {
        $this->verificarPermiso();
        $sol = $this->buscarPorId($id);
        if (!$sol || $sol['estado'] !== 'pendiente') return;

        $this->db->beginTransaction();
        try {
            // Crear el usuario en profesores
            $stmt = $this->db->prepare(
                'INSERT INTO profesores (nombre, apellido, email, password_hash, rol_id, activo)
                 VALUES (?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $sol['nombre'], $sol['apellido'], $sol['email'],
                $sol['password_hash'], $sol['rol_id'],
            ]);

            // Marcar solicitud como aprobada
            $this->db->prepare(
                "UPDATE solicitudes_cuenta SET estado='aprobada', revisado_por=?, fecha_revision=NOW() WHERE id=?"
            )->execute([$revisorId, $id]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function rechazar(int $id, int $revisorId, string $motivo): void
    {
        $this->verificarPermiso();
        $this->db->prepare(
            "UPDATE solicitudes_cuenta
             SET estado='rechazada', revisado_por=?, fecha_revision=NOW(), motivo_rechazo=?
             WHERE id=? AND estado='pendiente'"
        )->execute([$revisorId, $motivo, $id]);
    }
}
