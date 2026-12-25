<?php

/**
 * Qué cuenta de EduMeg ve los puntajes de cada correo. El primer ingreso vincula el correo con
 * esa cuenta (edumeg_id) y después solo entra la misma. EduMeg no confirma los correos: si la
 * cuenta vinculada no es del alumno, el personal la desvincula en Usuarios → Ingreso de alumnos.
 */
class AccesoAlumno extends ModeloBase
{
    /** Vincula el correo en el primer ingreso. Devuelve false si ya es de otra cuenta. */
    public function vincular(string $correo, int $edumegId, string $nombre): bool
    {
        $this->db->prepare(
            'INSERT IGNORE INTO alumnos_acceso (correo, edumeg_id, nombre_edumeg) VALUES (?, ?, ?)'
        )->execute([$correo, $edumegId, mb_substr($nombre, 0, 200)]);
        $stmt = $this->db->prepare('SELECT 1 FROM alumnos_acceso WHERE correo = ? AND edumeg_id = ?');
        $stmt->execute([$correo, $edumegId]);
        return (bool)$stmt->fetchColumn();
    }

    public function listar(): array
    {
        return $this->db->query(
            'SELECT x.correo, x.edumeg_id, x.nombre_edumeg, x.primer_ingreso,
                    (SELECT GROUP_CONCAT(DISTINCT a.nombre_completo SEPARATOR " / ")
                     FROM alumnos a
                     JOIN cursos c ON c.id = a.curso_id
                     JOIN anios_academicos aa ON aa.id = c.anio_academico_id AND aa.activo = 1
                     WHERE LOWER(TRIM(a.email)) = x.correo) AS nombre_gapi
             FROM alumnos_acceso x
             ORDER BY x.nombre_edumeg'
        )->fetchAll();
    }

    /** Libera el correo: queda para la próxima cuenta que entre con él. */
    public function desvincular(string $correo): void
    {
        $this->db->prepare('DELETE FROM alumnos_acceso WHERE correo = ?')->execute([$correo]);
    }
}
