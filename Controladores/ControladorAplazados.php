<?php

class ControladorAplazados extends ControladorBase
{
    /** Medidas de seguimiento: clave => [iniciales, etiqueta completa] */
    public const MEDIDAS = [
        'anotaciones'            => ['ini' => 'A',  'label' => 'Anotaciones'],
        'entrevista'             => ['ini' => 'E',  'label' => 'Entrevista'],
        'mensaje_privado'        => ['ini' => 'MP', 'label' => 'Mensaje privado'],
        'notificacion'           => ['ini' => 'N',  'label' => 'Notificación'],
        'entrevista_coordinador' => ['ini' => 'EC', 'label' => 'Entrevista con coordinador'],
        'entrevista_padres'      => ['ini' => 'EP', 'label' => 'Entrevista con padres'],
    ];

    public function lista(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $db         = Database::conexion();
        $anioId     = $this->anioActivoId();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->esAdmin();

        // Etapa: por GET (?etapa=1|2) o, por defecto, la etapa activa según la fecha
        $etapa = (int)($_GET['etapa'] ?? 0);
        if ($etapa !== 1 && $etapa !== 2) {
            $etapa = $this->etapaActivaPorFecha($db, $anioId);
        }

        // Aplazados (nota 1) de la etapa elegida, agrupados por curso
        $sql = "
            SELECT mc.id AS mc_id, m.nombre AS materia,
                   g.nombre AS grado_nombre, c.seccion, e.nombre AS especialidad_nombre,
                   a.id AS alumno_id,
                   COALESCE(NULLIF(a.nombre_registro,''), a.nombre_completo) AS alumno
            FROM materia_curso mc
            JOIN cursos c   ON c.id = mc.curso_id
            JOIN materias m ON m.id = mc.materia_id
            LEFT JOIN grados g        ON g.id = c.grado_id
            LEFT JOIN especialidades e ON e.id = c.especialidad_id
            JOIN (
                SELECT materia_curso_id, MIN(id) AS etapa1_id, MAX(id) AS etapa2_id
                FROM etapas GROUP BY materia_curso_id
            ) ep ON ep.materia_curso_id = mc.id
            JOIN resultado_etapa re
                ON re.etapa_id = CASE WHEN ? = 2 THEN ep.etapa2_id ELSE ep.etapa1_id END
                AND re.nota = 1
            JOIN alumnos a ON a.id = re.alumno_id
            WHERE c.anio_academico_id = ?
        ";
        $params = [$etapa, $anioId];
        if (!$esAdmin) {
            $sql     .= " AND mc.profesor_id = ?";
            $params[] = $profesorId;
        }
        $sql .= " ORDER BY g.id, e.nombre, c.seccion, m.nombre, alumno";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $cursos = [];  // mc_id => ['materia','seccion_label','alumnos'=>[]]
        foreach ($stmt->fetchAll() as $r) {
            $mc = (int)$r['mc_id'];
            if (!isset($cursos[$mc])) {
                $cursos[$mc] = [
                    'mc_id'         => $mc,
                    'materia'       => $r['materia'],
                    'seccion_label' => seccionCorta($r['grado_nombre'] ?? '', $r['seccion'] ?? '', $r['especialidad_nombre'] ?? null),
                    'alumnos'       => [],
                ];
            }
            $cursos[$mc]['alumnos'][] = ['id' => (int)$r['alumno_id'], 'nombre' => $r['alumno']];
        }
        $cursos = array_values($cursos);

        // Seguimiento ya guardado para esos alumnos/cursos en esta etapa
        $seguimiento = [];  // "mcId_alumnoId" => fila
        $mcIds = array_column($cursos, 'mc_id');
        if (!empty($mcIds)) {
            $ph = implode(',', array_fill(0, count($mcIds), '?'));
            $stSeg = $db->prepare(
                "SELECT * FROM aplazado_seguimiento WHERE etapa = ? AND materia_curso_id IN ($ph)"
            );
            $stSeg->execute(array_merge([$etapa], $mcIds));
            foreach ($stSeg->fetchAll() as $s) {
                $seguimiento[$s['materia_curso_id'] . '_' . $s['alumno_id']] = $s;
            }
        }

        $medidas = self::MEDIDAS;
        require __DIR__ . '/../Vistas/aplazados/lista.php';
    }

    public function guardar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $alumnoId = (int)($_POST['alumno_id'] ?? 0);
        $mcId     = (int)($_POST['materia_curso_id'] ?? 0);
        $etapa    = (int)($_POST['etapa'] ?? 1) === 2 ? 2 : 1;

        if (!$alumnoId || !$mcId || !$this->puedeAccederCurso($mcId)) {
            $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
        }

        // Flags de cada medida (0/1) y comentario
        $vals = [];
        foreach (array_keys(self::MEDIDAS) as $clave) {
            $vals[$clave] = !empty($_POST[$clave]) ? 1 : 0;
        }
        $comentario = trim($_POST['comentario'] ?? '');
        $profesorId = $this->profesorIdEfectivo();

        // Notificaciones: JSON {actual, estados:{n: 'enviado'|'firmado'}}
        // Cada notificación existe una vez fue enviada; 'firmado' = devuelta firmada.
        $notifJson = $this->normalizarNotificaciones($_POST['notificaciones'] ?? '');
        // El flag 'notificacion' queda en 1 si hay al menos una notificación registrada.
        $vals['notificacion'] = $notifJson === null ? 0 : 1;

        $cols = array_keys(self::MEDIDAS);
        $setCols = implode(', ', $cols);
        $ph      = implode(', ', array_fill(0, count($cols), '?'));
        $updates = implode(', ', array_map(fn($c) => "$c = VALUES($c)", $cols));

        $sql = "INSERT INTO aplazado_seguimiento
                    (alumno_id, materia_curso_id, etapa, $setCols, comentario, notificaciones, profesor_id)
                VALUES (?, ?, ?, $ph, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    $updates, comentario = VALUES(comentario),
                    notificaciones = VALUES(notificaciones), profesor_id = VALUES(profesor_id)";

        $params = array_merge(
            [$alumnoId, $mcId, $etapa],
            array_values($vals),
            [$comentario, $notifJson, $profesorId]
        );
        Database::conexion()->prepare($sql)->execute($params);

        $this->jsonRespuesta(true);
    }

    /** Sección Registro → Notificaciones: lista por curso los alumnos con notificaciones (fechas + devolución). */
    public function registroNotificaciones(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $db         = Database::conexion();
        $anioId     = $this->anioActivoId();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->esAdmin();

        $etapa = (int)($_GET['etapa'] ?? 0);
        if ($etapa !== 1 && $etapa !== 2) {
            $etapa = $this->etapaActivaPorFecha($db, $anioId);
        }

        $sql = "
            SELECT mc.id AS mc_id, m.nombre AS materia,
                   g.nombre AS grado_nombre, c.seccion, e.nombre AS especialidad_nombre,
                   a.id AS alumno_id,
                   COALESCE(NULLIF(a.nombre_registro,''), a.nombre_completo) AS alumno,
                   s.notificaciones, s.notificacion
            FROM aplazado_seguimiento s
            JOIN materia_curso mc ON mc.id = s.materia_curso_id
            JOIN cursos c   ON c.id = mc.curso_id
            JOIN materias m ON m.id = mc.materia_id
            LEFT JOIN grados g         ON g.id = c.grado_id
            LEFT JOIN especialidades e ON e.id = c.especialidad_id
            JOIN alumnos a ON a.id = s.alumno_id
            WHERE c.anio_academico_id = ? AND s.etapa = ?
              AND (s.notificacion = 1 OR (s.notificaciones IS NOT NULL AND s.notificaciones <> ''))
        ";
        $params = [$anioId, $etapa];
        if (!$esAdmin) {
            $sql     .= " AND mc.profesor_id = ?";
            $params[] = $profesorId;
        }
        $sql .= " ORDER BY g.id, e.nombre, c.seccion, m.nombre, alumno";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $cursos = [];
        foreach ($stmt->fetchAll() as $r) {
            $data    = json_decode($r['notificaciones'] ?? '', true);
            $estados = (is_array($data) && !empty($data['estados']) && is_array($data['estados'])) ? $data['estados'] : [];

            $notifs = [];
            foreach ($estados as $n => $val) {
                if (is_string($val)) $val = ['e' => $val, 'fe' => null, 'fd' => null];
                if (!is_array($val)) continue;
                $notifs[] = [
                    'n'  => (int)$n,
                    'e'  => ($val['e'] ?? 'enviado') === 'firmado' ? 'firmado' : 'enviado',
                    'fe' => $val['fe'] ?? null,
                    'fd' => $val['fd'] ?? null,
                ];
            }
            // Marcada con el sistema viejo (flag notificacion=1 sin JSON): mostrar N°1 sin fecha.
            if (empty($notifs)) {
                if ((int)$r['notificacion'] !== 1) continue;
                $notifs[] = ['n' => 1, 'e' => 'enviado', 'fe' => null, 'fd' => null];
            }
            usort($notifs, fn($a, $b) => $a['n'] <=> $b['n']);

            $mc = (int)$r['mc_id'];
            if (!isset($cursos[$mc])) {
                $cursos[$mc] = [
                    'mc_id'         => $mc,
                    'materia'       => $r['materia'],
                    'seccion_label' => seccionCorta($r['grado_nombre'] ?? '', $r['seccion'] ?? '', $r['especialidad_nombre'] ?? null),
                    'alumnos'       => [],
                ];
            }
            $cursos[$mc]['alumnos'][] = [
                'id'     => (int)$r['alumno_id'],
                'nombre' => $r['alumno'],
                'notifs' => $notifs,
            ];
        }
        $cursos = array_values($cursos);

        // Cursos disponibles para el botón "+ Nueva notificación" (todos, no solo aplazados)
        $cursosDisponibles = [];
        foreach ((new MateriaCurso())->listarPorAnio($anioId, $esAdmin ? null : $profesorId) as $r) {
            $cursosDisponibles[] = [
                'mc_id' => (int)$r['id'],
                'label' => seccionCorta($r['grado_nombre'] ?? '', $r['seccion'] ?? '', $r['especialidad_nombre'] ?? null) . ' · ' . $r['materia'],
            ];
        }

        require __DIR__ . '/../Vistas/registros/notificaciones.php';
    }

    /** (AJAX) Alumnos de un curso, para el selector de "+ Nueva notificación". */
    public function registroNotificacionAlumnos(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        $mcId = (int)($_GET['mc_id'] ?? 0);
        if (!$mcId || !$this->puedeAccederCurso($mcId)) {
            $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
        }
        $db = Database::conexion();
        $st = $db->prepare("SELECT curso_id FROM materia_curso WHERE id = ?");
        $st->execute([$mcId]);
        $cursoId = (int)($st->fetchColumn() ?: 0);

        $alumnos = [];
        if ($cursoId) {
            $sa = $db->prepare("SELECT id, COALESCE(NULLIF(nombre_registro,''), nombre_completo) AS nombre
                                FROM alumnos WHERE curso_id = ? ORDER BY nombre");
            $sa->execute([$cursoId]);
            foreach ($sa->fetchAll() as $a) {
                $alumnos[] = ['id' => (int)$a['id'], 'nombre' => $a['nombre']];
            }
        }
        $this->jsonRespuesta(true, ['alumnos' => $alumnos]);
    }

    /** (AJAX) Crea una notificación para un alumno (aplazado o no) desde la sección Registro. */
    public function registroNotificacionCrear(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        $alumnoId = (int)($_POST['alumno_id'] ?? 0);
        $mcId     = (int)($_POST['materia_curso_id'] ?? 0);
        $etapa    = (int)($_POST['etapa'] ?? 1) === 2 ? 2 : 1;
        if (!$alumnoId || !$mcId || !$this->puedeAccederCurso($mcId)) {
            $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
        }

        $db = Database::conexion();
        // El alumno debe pertenecer al curso de esa asignación
        $chk = $db->prepare("SELECT 1 FROM alumnos a
                             JOIN materia_curso mc ON mc.curso_id = a.curso_id
                             WHERE a.id = ? AND mc.id = ? LIMIT 1");
        $chk->execute([$alumnoId, $mcId]);
        if (!$chk->fetchColumn()) {
            $this->jsonRespuesta(false, ['error' => 'alumno_invalido']);
        }

        $fe = (isset($_POST['fecha']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['fecha']))
            ? $_POST['fecha'] : date('Y-m-d');

        // Agregar la nueva notificación (N = máx + 1) preservando las existentes
        $sg = $db->prepare("SELECT notificaciones FROM aplazado_seguimiento
                            WHERE alumno_id = ? AND materia_curso_id = ? AND etapa = ?");
        $sg->execute([$alumnoId, $mcId, $etapa]);
        $prev    = json_decode($sg->fetchColumn() ?: '', true);
        $estados = (is_array($prev) && !empty($prev['estados']) && is_array($prev['estados'])) ? $prev['estados'] : [];
        $maxN    = 0;
        foreach ($estados as $k => $v) { $maxN = max($maxN, (int)$k); }
        $next    = $maxN + 1;
        $estados[$next] = ['e' => 'enviado', 'fe' => $fe, 'fd' => null];

        $json       = $this->normalizarNotificaciones(json_encode(['actual' => $next, 'estados' => $estados]));
        $profesorId = $this->profesorIdEfectivo();

        $sql = "INSERT INTO aplazado_seguimiento (alumno_id, materia_curso_id, etapa, notificacion, notificaciones, profesor_id)
                VALUES (?, ?, ?, 1, ?, ?)
                ON DUPLICATE KEY UPDATE notificaciones = VALUES(notificaciones), notificacion = 1";
        $db->prepare($sql)->execute([$alumnoId, $mcId, $etapa, $json, $profesorId]);

        $this->jsonRespuesta(true);
    }

    /** Guarda (AJAX) las notificaciones editadas desde la sección Registro, sin tocar las demás medidas. */
    public function registroNotificacionGuardar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $alumnoId = (int)($_POST['alumno_id'] ?? 0);
        $mcId     = (int)($_POST['materia_curso_id'] ?? 0);
        $etapa    = (int)($_POST['etapa'] ?? 1) === 2 ? 2 : 1;
        if (!$alumnoId || !$mcId || !$this->puedeAccederCurso($mcId)) {
            $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
        }

        $notifJson = $this->normalizarNotificaciones($_POST['notificaciones'] ?? '');
        $flag      = $notifJson === null ? 0 : 1;

        $sql = "UPDATE aplazado_seguimiento
                SET notificaciones = ?, notificacion = ?
                WHERE alumno_id = ? AND materia_curso_id = ? AND etapa = ?";
        Database::conexion()->prepare($sql)->execute([$notifJson, $flag, $alumnoId, $mcId, $etapa]);

        $this->jsonRespuesta(true);
    }

    /**
     * Valida el JSON de notificaciones que llega del cliente y lo re-serializa limpio.
     * Estructura: {"actual": int>=1, "estados": {"1":"enviado|firmado", ...}}.
     * Devuelve el JSON normalizado, o null si no hay ninguna notificación registrada.
     */
    private function normalizarNotificaciones(string $raw): ?string
    {
        $data = json_decode($raw, true);
        if (!is_array($data)) return null;

        $fecha = fn($v) => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : null;

        // Cada notificación: {e:'enviado'|'firmado', fe:fecha enviada, fd:fecha devuelta/firmada}
        $estados = [];
        if (isset($data['estados']) && is_array($data['estados'])) {
            foreach ($data['estados'] as $num => $val) {
                $n = (int)$num;
                if ($n < 1 || $n > 99) continue;

                // Compatibilidad con el formato viejo (solo string 'enviado'/'firmado').
                if (is_string($val)) {
                    if ($val !== 'enviado' && $val !== 'firmado') continue;
                    $estados[$n] = ['e' => $val, 'fe' => null, 'fd' => null];
                    continue;
                }
                if (!is_array($val)) continue;

                $e = ($val['e'] ?? '');
                if ($e !== 'enviado' && $e !== 'firmado') continue;
                $fe = $fecha($val['fe'] ?? null);
                $fd = $e === 'firmado' ? $fecha($val['fd'] ?? null) : null;  // devuelta solo si firmada
                $estados[$n] = ['e' => $e, 'fe' => $fe, 'fd' => $fd];
            }
        }
        if (empty($estados)) return null;

        ksort($estados);
        $actual = (int)($data['actual'] ?? 1);
        $maxNum = max(array_keys($estados));
        if ($actual < 1)       $actual = 1;
        if ($actual > $maxNum + 1) $actual = $maxNum;  // no permitir números sueltos muy adelante

        // Forzar objeto en el JSON (claves numéricas) para leerlo cómodo en el cliente.
        return json_encode(['actual' => $actual, 'estados' => (object)$estados]);
    }

    /** Devuelve (JSON) notas, trabajos y anotaciones de un alumno en un curso, para el panel flotante. */
    public function detalle(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $alumnoId = (int)($_GET['alumno_id'] ?? 0);
        $mcId     = (int)($_GET['mc_id'] ?? 0);
        $etapa    = (int)($_GET['etapa'] ?? 1) === 2 ? 2 : 1;
        if (!$alumnoId || !$mcId || !$this->puedeAccederCurso($mcId)) {
            $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
        }
        $db = Database::conexion();

        // Rango de fechas de la etapa activa (para acotar las anotaciones)
        $stR = $db->prepare("
            SELECT MIN(fecha_inicio) AS ini, MAX(fecha_fin) AS fin
            FROM periodos_anecdoticos WHERE anio_academico_id = ? AND etapa = ?
        ");
        $stR->execute([$this->anioActivoId(), $etapa]);
        $rango = $stR->fetch();
        $etIni = $rango['ini'] ?? null;
        $etFin = $rango['fin'] ?? null;

        // Notas por etapa
        $stN = $db->prepare("
            SELECT et.id AS etapa_id, RANK() OVER (PARTITION BY et.materia_curso_id ORDER BY et.id) AS etapa_num,
                   re.nota, re.responsabilidad, re.integracion, re.puntaje_total
            FROM resultado_etapa re JOIN etapas et ON et.id = re.etapa_id
            WHERE et.materia_curso_id = ? AND re.alumno_id = ?
            ORDER BY et.id
        ");
        $stN->execute([$mcId, $alumnoId]);
        $notas = [];
        foreach ($stN->fetchAll() as $r) {
            if ((int)$r['etapa_num'] !== $etapa) continue;  // solo la etapa activa
            $notas[] = [
                'etapa'         => (int)$r['etapa_num'],
                'nota'          => $r['nota'] !== null ? (int)$r['nota'] : null,
                'r'             => $r['responsabilidad'],
                'i'             => $r['integracion'],
                'puntaje_total' => $r['puntaje_total'] !== null ? (int)$r['puntaje_total'] : null,
                'max_total'     => $this->maxTotalEtapa($db, (int)$r['etapa_id']),
            ];
        }

        // Trabajos (tareas) por etapa con el puntaje del alumno
        $stT = $db->prepare("
            SELECT DENSE_RANK() OVER (PARTITION BY et.materia_curso_id ORDER BY et.id) AS etapa_num,
                   t.nombre, t.puntaje_maximo, cal.puntos_obtenidos
            FROM tareas t JOIN etapas et ON et.id = t.etapa_id
            LEFT JOIN calificaciones cal ON cal.tarea_id = t.id AND cal.alumno_id = ?
            WHERE et.materia_curso_id = ?
            ORDER BY et.id, t.id
        ");
        $stT->execute([$alumnoId, $mcId]);
        $tareas = [];
        foreach ($stT->fetchAll() as $r) {
            if ((int)$r['etapa_num'] !== $etapa) continue;  // solo la etapa activa
            $tareas[] = [
                'etapa'  => (int)$r['etapa_num'],
                'nombre' => $r['nombre'],
                'max'    => (int)$r['puntaje_maximo'],
                'pts'    => $r['puntos_obtenidos'] !== null ? (int)$r['puntos_obtenidos'] : null,
            ];
        }

        // Anotaciones (solo las que caen en el rango de fechas de la etapa activa)
        if ($etIni && $etFin) {
            $stA = $db->prepare("
                SELECT fecha, tipo, texto, signo FROM anotaciones_anecdoticas
                WHERE alumno_id = ? AND materia_curso_id = ? AND fecha BETWEEN ? AND ?
                ORDER BY fecha DESC, id DESC
            ");
            $stA->execute([$alumnoId, $mcId, $etIni, $etFin]);
        } else {
            $stA = $db->prepare("
                SELECT fecha, tipo, texto, signo FROM anotaciones_anecdoticas
                WHERE alumno_id = ? AND materia_curso_id = ? ORDER BY fecha DESC, id DESC
            ");
            $stA->execute([$alumnoId, $mcId]);
        }
        $anotaciones = [];
        foreach ($stA->fetchAll() as $r) {
            $anotaciones[] = [
                'fecha' => $r['fecha'],
                'tipo'  => $r['tipo'],
                'texto' => $r['texto'],
                'signo' => $r['signo'] !== null ? (int)$r['signo'] : null,
            ];
        }

        $this->jsonRespuesta(true, ['notas' => $notas, 'tareas' => $tareas, 'anotaciones' => $anotaciones]);
    }

    /** Puntaje máximo posible de una etapa: suma de tareas con categoría que cuentan al total */
    private function maxTotalEtapa(PDO $db, int $etapaId): int
    {
        $st = $db->prepare(
            "SELECT COALESCE(SUM(puntaje_maximo), 0)
             FROM tareas
             WHERE etapa_id = ? AND categoria <> '' AND cuenta_puntaje = 1"
        );
        $st->execute([$etapaId]);
        return (int) $st->fetchColumn();
    }

    /** Etapa (1/2) cuyo rango de fechas contiene hoy; si no, la última iniciada; por defecto 1. */
    private function etapaActivaPorFecha(PDO $db, int $anioId): int
    {
        if (!$anioId) return 1;
        $st = $db->prepare("
            SELECT etapa, MIN(fecha_inicio) AS ini, MAX(fecha_fin) AS fin
            FROM periodos_anecdoticos WHERE anio_academico_id = ? GROUP BY etapa
        ");
        $st->execute([$anioId]);
        $hoy = date('Y-m-d');
        $activa = 0; $maxIniciada = 0;
        foreach ($st->fetchAll() as $r) {
            $e = (int)$r['etapa'];
            if ($r['ini'] && $r['ini'] <= $hoy) $maxIniciada = max($maxIniciada, $e);
            if ($r['ini'] && $r['fin'] && $hoy >= $r['ini'] && $hoy <= $r['fin']) $activa = $e;
        }
        return $activa ?: ($maxIniciada ?: 1);
    }
}
