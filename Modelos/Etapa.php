<?php

class Etapa extends ModeloBase
{
    public function listarPorMateriaCurso(int $materiaCursoId, int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        $this->validarPropiedadMateriaCurso($materiaCursoId, $profesorId);
        $stmt = $this->db->prepare(
            'SELECT id, materia_curso_id, nombre, orden, fecha_inicio, fecha_fin
             FROM etapas
             WHERE materia_curso_id = ?
             ORDER BY orden'
        );
        $stmt->execute([$materiaCursoId]);
        return $stmt->fetchAll();
    }

    public function buscarPorId(int $id, int $profesorId): ?array
    {
        $this->verificarPermiso($profesorId);
        $stmt = $this->db->prepare(
            'SELECT e.id, e.materia_curso_id, e.nombre, e.orden, e.fecha_inicio, e.fecha_fin
             FROM etapas e
             JOIN materia_curso mc ON mc.id = e.materia_curso_id
             WHERE e.id = ? AND mc.profesor_id = ?
             LIMIT 1'
        );
        $stmt->execute([$id, $profesorId]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public function crear(array $datos): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO etapas (materia_curso_id, nombre, orden, fecha_inicio, fecha_fin)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $datos['materia_curso_id'],
            $datos['nombre'],
            $datos['orden'],
            $datos['fecha_inicio'] ?? null,
            $datos['fecha_fin']    ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Garantiza que existan exactamente 2 etapas para el materia_curso. */
    public function asegurarEtapas(int $materiaCursoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, orden FROM etapas WHERE materia_curso_id = ? ORDER BY orden'
        );
        $stmt->execute([$materiaCursoId]);
        $etapas = $stmt->fetchAll();

        $nombres = ['1ra Etapa', '2da Etapa'];
        for ($i = count($etapas) + 1; $i <= 2; $i++) {
            $this->crear([
                'materia_curso_id' => $materiaCursoId,
                'nombre'           => $nombres[$i - 1],
                'orden'            => $i,
            ]);
        }

        if (count($etapas) < 2) {
            $stmt->execute([$materiaCursoId]);
            $etapas = $stmt->fetchAll();
        }
        return $etapas;
    }

    public function listarPorMateriaCursoAdmin(int $materiaCursoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nombre, orden FROM etapas WHERE materia_curso_id = ? ORDER BY orden'
        );
        $stmt->execute([$materiaCursoId]);
        return $stmt->fetchAll();
    }

    private function validarPropiedadMateriaCurso(int $materiaCursoId, int $profesorId): void
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM materia_curso WHERE id = ? AND profesor_id = ? LIMIT 1'
        );
        $stmt->execute([$materiaCursoId, $profesorId]);
        if (!$stmt->fetch()) {
            throw new RuntimeException('Acceso denegado: materia_curso no pertenece al profesor.');
        }
    }
}
