<?php

class MateriaCurso extends ModeloBase
{
    public function listarPorProfesor(int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        $stmt = $this->db->prepare(
            'SELECT mc.id, mc.materia_id, mc.curso_id, mc.profesor_id,
                    m.nombre AS materia_nombre, c.nombre AS curso_nombre
             FROM materia_curso mc
             JOIN materias m ON m.id = mc.materia_id
             JOIN cursos   c ON c.id = mc.curso_id
             WHERE mc.profesor_id = ?
             ORDER BY m.nombre, c.nombre'
        );
        $stmt->execute([$profesorId]);
        return $stmt->fetchAll();
    }

    /**
     * Asignaciones (materia_curso) de un año, con los datos para armar la etiqueta
     * corta del curso (seccionCorta) y el nombre de la materia.
     * $profesorId = null → todas (admin); un id → solo las de ese docente.
     * Columnas: id, materia, grado_nombre, seccion, especialidad_nombre.
     */
    public function listarPorAnio(int $anioId, ?int $profesorId = null): array
    {
        $sql = 'SELECT mc.id, m.nombre AS materia, g.nombre AS grado_nombre,
                       c.seccion, e.nombre AS especialidad_nombre
                FROM materia_curso mc
                JOIN cursos c   ON c.id = mc.curso_id
                JOIN materias m ON m.id = mc.materia_id
                LEFT JOIN grados g         ON g.id = c.grado_id
                LEFT JOIN especialidades e ON e.id = c.especialidad_id
                WHERE c.anio_academico_id = ?';
        $params = [$anioId];
        if ($profesorId !== null) {
            $sql     .= ' AND mc.profesor_id = ?';
            $params[] = $profesorId;
        }
        $sql .= ' ORDER BY g.id, e.nombre, c.seccion, m.nombre';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Verifica que el profesor sea dueño del materia_curso antes de cualquier operación. */
    public function perteneceAlProfesor(int $materiaCursoId, int $profesorId): bool
    {
        $this->verificarPermiso($profesorId);
        $stmt = $this->db->prepare(
            'SELECT 1 FROM materia_curso WHERE id = ? AND profesor_id = ? LIMIT 1'
        );
        $stmt->execute([$materiaCursoId, $profesorId]);
        return (bool) $stmt->fetch();
    }
}
