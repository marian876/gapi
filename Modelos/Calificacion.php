<?php

class Calificacion extends ModeloBase
{
    public function listarPorTarea(int $tareaId, int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        $stmt = $this->db->prepare(
            'SELECT c.id, c.tarea_id, c.alumno_id, c.puntos_obtenidos,
                    c.estado_entrega, c.comentarios, c.fecha_actualizacion,
                    a.nombre_completo AS alumno_nombre
             FROM calificaciones c
             JOIN alumnos a ON a.id = c.alumno_id
             JOIN tareas t  ON t.id = c.tarea_id
             JOIN etapas e  ON e.id = t.etapa_id
             JOIN materia_curso mc ON mc.id = e.materia_curso_id
             WHERE c.tarea_id = ? AND mc.profesor_id = ?
             ORDER BY a.nombre_completo'
        );
        $stmt->execute([$tareaId, $profesorId]);
        return $stmt->fetchAll();
    }

    /** Devuelve grid [alumno_id][tarea_id] => puntos para todos los alumnos de una etapa. */
    public function listarGridPorEtapa(int $etapaId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.alumno_id, c.tarea_id, c.puntos_obtenidos
             FROM calificaciones c
             JOIN tareas t ON t.id = c.tarea_id
             WHERE t.etapa_id = ?'
        );
        $stmt->execute([$etapaId]);
        $grid = [];
        foreach ($stmt->fetchAll() as $f) {
            $grid[(int)$f['alumno_id']][(int)$f['tarea_id']] = (int)$f['puntos_obtenidos'];
        }
        return $grid;
    }

    /** Guarda solo puntos sin requerir estado de entrega (uso desde la grilla). */
    public function guardarPuntos(int $tareaId, int $alumnoId, int $puntos): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO calificaciones (tarea_id, alumno_id, puntos_obtenidos, estado_entrega, fecha_actualizacion)
             VALUES (?, ?, ?, "Entregado", NOW())
             ON DUPLICATE KEY UPDATE
               puntos_obtenidos    = VALUES(puntos_obtenidos),
               fecha_actualizacion = NOW()'
        );
        $stmt->execute([$tareaId, $alumnoId, $puntos]);
    }

    /**
     * Deja la celda en blanco: elimina la calificación de un alumno en una tarea
     * (una celda sin fila = sin puntaje = trabajo no presentado).
     */
    public function borrarPunto(int $tareaId, int $alumnoId): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM calificaciones WHERE tarea_id = ? AND alumno_id = ?'
        );
        $stmt->execute([$tareaId, $alumnoId]);
    }

    public function guardar(array $datos, int $profesorId): void
    {
        $this->verificarPermiso($profesorId);
        $this->validarPropiedadTarea((int)$datos['tarea_id'], $profesorId);

        $estadosValidos = [
            'Entregado', 'No entregado', 'Visto', 'Devuelta',
            'Entregado de nuevo', 'Entregado con retraso', 'Revisión de necesidades',
        ];
        if (!in_array($datos['estado_entrega'], $estadosValidos, true)) {
            throw new InvalidArgumentException('Estado de entrega inválido.');
        }

        // INSERT o UPDATE si ya existe el registro para este alumno+tarea
        $stmt = $this->db->prepare(
            'INSERT INTO calificaciones (tarea_id, alumno_id, puntos_obtenidos, estado_entrega, comentarios, fecha_actualizacion)
             VALUES (?, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
               puntos_obtenidos   = VALUES(puntos_obtenidos),
               estado_entrega     = VALUES(estado_entrega),
               comentarios        = VALUES(comentarios),
               fecha_actualizacion = NOW()'
        );
        $stmt->execute([
            $datos['tarea_id'],
            $datos['alumno_id'],
            $datos['puntos_obtenidos'],
            $datos['estado_entrega'],
            $datos['comentarios'] ?? null,
        ]);
    }

    private function validarPropiedadTarea(int $tareaId, int $profesorId): void
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM tareas t
             JOIN etapas e ON e.id = t.etapa_id
             JOIN materia_curso mc ON mc.id = e.materia_curso_id
             WHERE t.id = ? AND mc.profesor_id = ?
             LIMIT 1'
        );
        $stmt->execute([$tareaId, $profesorId]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Acceso denegado: tarea no pertenece al profesor.');
        }
    }
}
