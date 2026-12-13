<?php

class ResultadoFinal extends ModeloBase
{
    public function listarPorMateriaCurso(int $materiaCursoId, int $anio): array
    {
        $this->verificarPermiso(0);
        $stmt = $this->db->prepare(
            'SELECT rf.alumno_id, rf.suma_calific, rf.nota_final,
                    rf.ex_complementario, rf.ex_regular, rf.observaciones
             FROM resultado_final rf
             WHERE rf.materia_curso_id = ? AND rf.anio = ?'
        );
        $stmt->execute([$materiaCursoId, $anio]);
        return $stmt->fetchAll();
    }

    public function guardar(array $datos): void
    {
        $this->verificarPermiso(0);
        $stmt = $this->db->prepare(
            'INSERT INTO resultado_final
               (alumno_id, materia_curso_id, anio, suma_calific, nota_final,
                ex_complementario, ex_regular, observaciones)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               suma_calific      = VALUES(suma_calific),
               nota_final        = VALUES(nota_final),
               ex_complementario = VALUES(ex_complementario),
               ex_regular        = VALUES(ex_regular),
               observaciones     = VALUES(observaciones)'
        );
        $stmt->execute([
            $datos['alumno_id'],
            $datos['materia_curso_id'],
            $datos['anio'],
            $datos['suma_calific'],
            $datos['nota_final'],
            $datos['ex_complementario'] ?? null,
            $datos['ex_regular'] ?? null,
            $datos['observaciones'] ?? null,
        ]);
    }
}
