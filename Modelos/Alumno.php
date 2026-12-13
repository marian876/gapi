<?php

class Alumno extends ModeloBase
{
    public function listarPorCursoAdmin(int $cursoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre_completo FROM alumnos WHERE curso_id = ? ORDER BY nombre_completo'
        );
        $stmt->execute([$cursoId]);
        return $stmt->fetchAll();
    }

    public function listarCompletoPorCurso(int $cursoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre_completo, nombre_registro, email FROM alumnos WHERE curso_id = ? ORDER BY nombre_completo'
        );
        $stmt->execute([$cursoId]);
        return $stmt->fetchAll();
    }

    public function guardarNombresRegistro(array $ids, array $nombres): void
    {
        $stmt = $this->db->prepare("UPDATE alumnos SET nombre_registro = ? WHERE id = ?");
        foreach ($ids as $i => $id) {
            $nombre = trim($nombres[$i] ?? '');
            $stmt->execute([$nombre === '' ? null : $nombre, (int)$id]);
        }
    }

    public function contarPorCurso(int $cursoId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM alumnos WHERE curso_id = ?');
        $stmt->execute([$cursoId]);
        return (int) $stmt->fetchColumn();
    }

    /** Inserta o actualiza un alumno por email+curso. No requiere UNIQUE en DB. */
    public function importarUno(int $cursoId, string $email, string $nombreCompleto): void
    {
        $check = $this->db->prepare('SELECT id FROM alumnos WHERE email = ? AND curso_id = ? LIMIT 1');
        $check->execute([$email, $cursoId]);
        if ($existing = $check->fetch()) {
            $this->db->prepare('UPDATE alumnos SET nombre_completo = ? WHERE id = ?')
                     ->execute([$nombreCompleto, (int)$existing['id']]);
        } else {
            $this->db->prepare('INSERT INTO alumnos (nombre_completo, email, curso_id) VALUES (?, ?, ?)')
                     ->execute([$nombreCompleto, $email, $cursoId]);
        }
    }

    public function eliminar(int $id): void
    {
        $this->db->prepare('DELETE FROM alumnos WHERE id = ?')->execute([$id]);
    }

    public function tienCalificaciones(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM calificaciones WHERE alumno_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool) $stmt->fetch();
    }

    public function listarPorCurso(int $cursoId, int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        // Solo devuelve alumnos de cursos que el profesor tenga asignados
        $stmt = $this->db->prepare(
            'SELECT a.id, a.nombre_completo, a.email, a.curso_id
             FROM alumnos a
             WHERE a.curso_id = ?
               AND EXISTS (
                   SELECT 1 FROM materia_curso mc
                   WHERE mc.curso_id = a.curso_id AND mc.profesor_id = ?
               )
             ORDER BY a.nombre_completo'
        );
        $stmt->execute([$cursoId, $profesorId]);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id, int $profesorId): ?array
    {
        $this->verificarPermiso($profesorId);
        $stmt = $this->db->prepare(
            'SELECT a.id, a.nombre_completo, a.email, a.curso_id
             FROM alumnos a
             WHERE a.id = ?
               AND EXISTS (
                   SELECT 1 FROM materia_curso mc
                   WHERE mc.curso_id = a.curso_id AND mc.profesor_id = ?
               )
             LIMIT 1'
        );
        $stmt->execute([$id, $profesorId]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }
}
