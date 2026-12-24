<?php

/**
 * Qué cuenta de EduMeg puede ver los puntajes de cada correo. En EduMeg cualquiera puede
 * registrarse con un correo sin confirmarlo; por eso el primer ingreso queda pendiente hasta
 * que el personal lo habilita, y después solo entra esa misma cuenta (edumeg_id).
 */
class AccesoAlumno extends ModeloBase
{
    /** Registra el primer intento de un correo; no reemplaza la cuenta ya registrada. */
    public function registrar(string $correo, int $edumegId, string $nombre): void
    {
        $this->db->prepare(
            'INSERT IGNORE INTO alumnos_acceso (correo, edumeg_id, nombre_edumeg) VALUES (?, ?, ?)'
        )->execute([$correo, $edumegId, mb_substr($nombre, 0, 200)]);
    }

    /** 'habilitado' | 'pendiente' | 'otra_cuenta' */
    public function estado(string $correo, int $edumegId): string
    {
        $stmt = $this->db->prepare('SELECT edumeg_id, habilitado FROM alumnos_acceso WHERE correo = ?');
        $stmt->execute([$correo]);
        $f = $stmt->fetch();
        if (!$f) return 'pendiente';
        if ((int)$f['edumeg_id'] !== $edumegId) return 'otra_cuenta';
        return $f['habilitado'] ? 'habilitado' : 'pendiente';
    }

    public function listar(): array
    {
        return $this->db->query(
            'SELECT x.correo, x.edumeg_id, x.nombre_edumeg, x.habilitado, x.primer_ingreso,
                    (SELECT GROUP_CONCAT(DISTINCT a.nombre_completo SEPARATOR " / ")
                     FROM alumnos a
                     JOIN cursos c ON c.id = a.curso_id
                     JOIN anios_academicos aa ON aa.id = c.anio_academico_id AND aa.activo = 1
                     WHERE LOWER(TRIM(a.email)) = x.correo) AS nombre_gapi
             FROM alumnos_acceso x
             ORDER BY x.habilitado, x.nombre_edumeg'
        )->fetchAll();
    }

    /** Se habilita la cuenta que se vio en pantalla: si cambió mientras tanto, no hace nada. */
    public function habilitar(string $correo, int $edumegId, int $profesorId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE alumnos_acceso SET habilitado = 1, habilitado_por = ? WHERE correo = ? AND edumeg_id = ? AND habilitado = 0'
        );
        $stmt->execute([$profesorId, $correo, $edumegId]);
        return $stmt->rowCount() === 1;
    }

    /** Corta el acceso; el próximo ingreso vuelve a quedar pendiente. */
    public function quitar(string $correo): void
    {
        $this->db->prepare('DELETE FROM alumnos_acceso WHERE correo = ?')->execute([$correo]);
    }
}
