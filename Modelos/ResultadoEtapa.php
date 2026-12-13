<?php

class ResultadoEtapa extends ModeloBase
{
    public function listarPorEtapa(int $etapaId, int $profesorId): array
    {
        $this->verificarPermiso($profesorId);
        if ($profesorId > 0) {
            $stmt = $this->db->prepare(
                'SELECT re.alumno_id, re.etapa_id, re.cp_obtenido, re.ci_obtenido,
                        re.cd_obtenido, re.puntaje_total, re.nota,
                        re.responsabilidad, re.responsabilidad_origen,
                        re.integracion, re.integracion_origen, re.observacion,
                        a.nombre_completo AS alumno_nombre
                 FROM resultado_etapa re
                 JOIN alumnos a ON a.id = re.alumno_id
                 JOIN etapas e  ON e.id = re.etapa_id
                 JOIN materia_curso mc ON mc.id = e.materia_curso_id
                 WHERE re.etapa_id = ? AND mc.profesor_id = ?
                 ORDER BY a.nombre_completo'
            );
            $stmt->execute([$etapaId, $profesorId]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT re.alumno_id, re.etapa_id, re.cp_obtenido, re.ci_obtenido,
                        re.cd_obtenido, re.puntaje_total, re.nota,
                        re.responsabilidad, re.responsabilidad_origen,
                        re.integracion, re.integracion_origen, re.observacion,
                        a.nombre_completo AS alumno_nombre
                 FROM resultado_etapa re
                 JOIN alumnos a ON a.id = re.alumno_id
                 WHERE re.etapa_id = ?
                 ORDER BY a.nombre_completo'
            );
            $stmt->execute([$etapaId]);
        }
        return $stmt->fetchAll();
    }

    public function guardarCondicionantes(int $alumnoId, int $etapaId, ?string $responsabilidad, ?string $integracion): void
    {
        $this->verificarPermiso(0);
        // UPSERT: crea la fila si no existe (grades en 0), actualiza solo R/I si ya existe
        $this->db->prepare(
            'INSERT INTO resultado_etapa
                 (alumno_id, etapa_id, cp_obtenido, ci_obtenido, cd_obtenido, puntaje_total, nota,
                  responsabilidad, integracion)
             VALUES (?, ?, 0, 0, 0, 0, NULL, ?, ?)
             ON DUPLICATE KEY UPDATE
                 responsabilidad = VALUES(responsabilidad),
                 integracion     = VALUES(integracion)'
        )->execute([$alumnoId, $etapaId, $responsabilidad ?: null, $integracion ?: null]);
    }

    /** Actualiza solo las columnas de calificación (CP/CI/CD/total/nota) sin tocar R/I. */
    public function guardarGrades(int $alumnoId, int $etapaId, int $cp, int $ci, int $cd, int $total, int $nota): void
    {
        $this->verificarPermiso(0);
        $this->db->prepare(
            'INSERT INTO resultado_etapa
                 (alumno_id, etapa_id, cp_obtenido, ci_obtenido, cd_obtenido, puntaje_total, nota)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               cp_obtenido   = VALUES(cp_obtenido),
               ci_obtenido   = VALUES(ci_obtenido),
               cd_obtenido   = VALUES(cd_obtenido),
               puntaje_total = VALUES(puntaje_total),
               nota          = VALUES(nota)'
        )->execute([$alumnoId, $etapaId, $cp, $ci, $cd, $total, $nota]);
    }

    public function guardar(array $datos, int $profesorId): void
    {
        $this->verificarPermiso($profesorId);

        $stmt = $this->db->prepare(
            'INSERT INTO resultado_etapa
               (alumno_id, etapa_id, cp_obtenido, ci_obtenido, cd_obtenido, puntaje_total, nota,
                responsabilidad, responsabilidad_origen, integracion, integracion_origen, observacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               cp_obtenido            = VALUES(cp_obtenido),
               ci_obtenido            = VALUES(ci_obtenido),
               cd_obtenido            = VALUES(cd_obtenido),
               puntaje_total          = VALUES(puntaje_total),
               nota                   = VALUES(nota),
               responsabilidad        = VALUES(responsabilidad),
               responsabilidad_origen = VALUES(responsabilidad_origen),
               integracion            = VALUES(integracion),
               integracion_origen     = VALUES(integracion_origen),
               observacion            = VALUES(observacion)'
        );
        $stmt->execute([
            $datos['alumno_id'],
            $datos['etapa_id'],
            $datos['cp_obtenido'],
            $datos['ci_obtenido'],
            $datos['cd_obtenido'],
            $datos['puntaje_total'],
            $datos['nota'],
            $datos['responsabilidad'] ?? null,
            $datos['responsabilidad_origen'] ?? 'manual',
            $datos['integracion'] ?? null,
            $datos['integracion_origen'] ?? 'manual',
            $datos['observacion'] ?? null,
        ]);
    }
}
