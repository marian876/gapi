<?php

class Tarea extends ModeloBase
{
    public function listarPorEtapa(int $etapaId, int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        if ($profesorId > 0) {
            $stmt = $this->db->prepare(
                'SELECT t.id, t.etapa_id, t.nombre, t.nombre_corto, t.categoria, t.puntaje_maximo,
                        t.cuenta_puntaje, t.fecha_entrega, t.origen, t.tarea_externa_id
                 FROM tareas t
                 JOIN etapas e ON e.id = t.etapa_id
                 JOIN materia_curso mc ON mc.id = e.materia_curso_id
                 WHERE t.etapa_id = ? AND mc.profesor_id = ?
                 ORDER BY t.fecha_entrega, (t.nombre + 0), t.nombre'
            );
            $stmt->execute([$etapaId, $profesorId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT t.id, t.etapa_id, t.nombre, t.nombre_corto, t.categoria, t.puntaje_maximo,
                        t.cuenta_puntaje, t.fecha_entrega, t.origen, t.tarea_externa_id
                 FROM tareas t
                 WHERE t.etapa_id = ?
                 ORDER BY t.fecha_entrega, (t.nombre + 0), t.nombre'
            );
            $stmt->execute([$etapaId]);
        }
        return $stmt->fetchAll();
    }

    public function buscarPorNombreYEtapa(int $etapaId, string $nombre): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, categoria, puntaje_maximo FROM tareas WHERE etapa_id = ? AND nombre = ? LIMIT 1'
        );
        $stmt->execute([$etapaId, $nombre]);
        return $stmt->fetch() ?: null;
    }

    public function actualizarMax(int $id, int $max): void
    {
        $this->db->prepare('UPDATE tareas SET puntaje_maximo = ? WHERE id = ?')->execute([$max, $id]);
    }

    public function actualizar(int $id, string $nombre, ?string $nombreCorto, int $max, string $categoria): void
    {
        $this->verificarPermiso(0);
        if (!in_array($categoria, ['CP','CI','CD',''], true)) {
            throw new InvalidArgumentException('Categoría inválida.');
        }
        $this->db->prepare(
            'UPDATE tareas SET nombre = ?, nombre_corto = ?, puntaje_maximo = ?, categoria = ? WHERE id = ?'
        )->execute([$nombre, $nombreCorto ?: null, $max, $categoria, $id]);
    }

    public function crear(array $datos, int $profesorId): int
    {
        $this->verificarPermiso($profesorId);
        if ($profesorId > 0) {
            $this->validarPropiedadEtapa((int)$datos['etapa_id'], $profesorId);
        }

        // categoria validada en el servidor — '' = auxiliar (no suma puntos)
        $categoriasValidas = ['CP', 'CI', 'CD', ''];
        if (!in_array($datos['categoria'], $categoriasValidas, true)) {
            throw new InvalidArgumentException('Categoría inválida.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO tareas (etapa_id, nombre, nombre_corto, categoria, puntaje_maximo, fecha_entrega, origen, tarea_externa_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $datos['etapa_id'],
            $datos['nombre'],
            $datos['nombre_corto'] ?? null,
            $datos['categoria'],
            $datos['puntaje_maximo'],
            $datos['fecha_entrega'] ?? null,
            $datos['origen'] ?? 'manual',
            $datos['tarea_externa_id'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizarCuentaPuntaje(int $id, bool $cuenta): void
    {
        $this->db->prepare('UPDATE tareas SET cuenta_puntaje = ? WHERE id = ?')
            ->execute([(int)$cuenta, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->prepare('DELETE FROM calificaciones WHERE tarea_id = ?')->execute([$id]);
        $this->db->prepare('DELETE FROM tareas WHERE id = ?')->execute([$id]);
    }

    private function validarPropiedadEtapa(int $etapaId, int $profesorId): void
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM etapas e
             JOIN materia_curso mc ON mc.id = e.materia_curso_id
             WHERE e.id = ? AND mc.profesor_id = ?
             LIMIT 1'
        );
        $stmt->execute([$etapaId, $profesorId]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Acceso denegado: etapa no pertenece al profesor.');
        }
    }
}
