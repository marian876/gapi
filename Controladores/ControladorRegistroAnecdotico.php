<?php

class ControladorRegistroAnecdotico extends ControladorBase
{
    public function datos(): void
    {
        $this->requirePermiso('gestionar_cursos');

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();

        $periodos = [];
        if ($anioId) {
            $stmt = $db->prepare('SELECT * FROM periodos_anecdoticos WHERE anio_academico_id = ? ORDER BY numero');
            $stmt->execute([$anioId]);
            $periodos = $stmt->fetchAll();
        }

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/registros/datos.php';
    }

    public function datosGuardar(): void
    {
        $this->requirePermiso('gestionar_cursos');

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();

        $id          = (int)($_POST['id']          ?? 0);
        $etapa       = (int)($_POST['etapa']       ?? 1) === 2 ? 2 : 1;
        $fechaInicio = trim($_POST['fecha_inicio'] ?? '');
        $fechaFin    = trim($_POST['fecha_fin']    ?? '');

        if (!$anioId || $fechaInicio === '' || $fechaFin === '') {
            $this->flash('error', 'Completá las fechas de inicio y fin.');
            $this->redirigir('/registros/datos');
        }

        if ($fechaFin < $fechaInicio) {
            $this->flash('error', 'La fecha de fin debe ser posterior a la de inicio.');
            $this->redirigir('/registros/datos');
        }

        if ($id > 0) {
            $db->prepare('UPDATE periodos_anecdoticos SET etapa = ?, fecha_inicio = ?, fecha_fin = ? WHERE id = ? AND anio_academico_id = ?')
               ->execute([$etapa, $fechaInicio, $fechaFin, $id, $anioId]);
            $this->flash('ok', 'Registro actualizado.');
        } else {
            $stmtMax = $db->prepare('SELECT COALESCE(MAX(numero), 0) FROM periodos_anecdoticos WHERE anio_academico_id = ?');
            $stmtMax->execute([$anioId]);
            $numero = (int)$stmtMax->fetchColumn() + 1;

            $db->prepare('INSERT INTO periodos_anecdoticos (anio_academico_id, numero, etapa, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?, ?)')
               ->execute([$anioId, $numero, $etapa, $fechaInicio, $fechaFin]);
            $this->flash('ok', "Registro $numero agregado.");
        }

        $this->redirigir('/registros/datos');
    }

    public function planilla(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');
        $mcId       = (int)($_GET['mc_id'] ?? 0);

        $cursos = (new MateriaCurso())->listarPorAnio($anioId, $esAdmin ? null : $profesorId);

        if ($mcId > 0 && !$esAdmin) {
            $permitidos = array_map('intval', array_column($cursos, 'id'));
            if (!in_array($mcId, $permitidos, true)) { $mcId = 0; }
        }

        $alumnos          = [];
        $anotacionesMap   = [];
        $etapas           = [];
        $integracionMap   = [];

        if ($mcId > 0) {
            $stmtA = $db->prepare("
                SELECT DISTINCT a.id, a.nombre_completo, a.nombre_registro
                FROM resultado_etapa re
                JOIN etapas et ON et.id = re.etapa_id
                JOIN alumnos a ON a.id = re.alumno_id
                WHERE et.materia_curso_id = ?
                ORDER BY COALESCE(NULLIF(a.nombre_registro,''), a.nombre_completo)
            ");
            $stmtA->execute([$mcId]);
            $alumnos = $stmtA->fetchAll();

            $stmtAn = $db->prepare("
                SELECT * FROM anotaciones_anecdoticas
                WHERE materia_curso_id = ?
                ORDER BY fecha DESC, id DESC
            ");
            $stmtAn->execute([$mcId]);
            foreach ($stmtAn->fetchAll() as $an) {
                $anotacionesMap[(int)$an['alumno_id']][] = $an;
            }

            // Conducta integrativa por alumno y etapa (1ra = etapa menor, 2da = etapa mayor)
            $stInt = $db->prepare("
                SELECT re.alumno_id, re.integracion,
                       RANK() OVER (PARTITION BY et.materia_curso_id ORDER BY et.id) AS etapa_num
                FROM resultado_etapa re
                JOIN etapas et ON et.id = re.etapa_id
                WHERE et.materia_curso_id = ? AND re.integracion IS NOT NULL
            ");
            $stInt->execute([$mcId]);
            foreach ($stInt->fetchAll() as $row) {
                $integracionMap[(int)$row['alumno_id']][(int)$row['etapa_num']] = $row['integracion'];
            }

            $stEt = $db->prepare("
                SELECT etapa, MIN(fecha_inicio) AS fecha_inicio, MAX(fecha_fin) AS fecha_fin
                FROM periodos_anecdoticos
                WHERE anio_academico_id = ?
                GROUP BY etapa ORDER BY etapa
            ");
            $stEt->execute([$anioId]);
            $rawEt = $stEt->fetchAll();
            $nombres = [1 => '1ra Etapa', 2 => '2da Etapa'];
            $etapas = array_map(fn($r) => [
                'nombre'      => $nombres[(int)$r['etapa']] ?? ('Etapa ' . $r['etapa']),
                'fecha_inicio'=> $r['fecha_inicio'],
                'fecha_fin'   => $r['fecha_fin'],
            ], $rawEt);
        }

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/registros/planilla.php';
    }

    public function anotaciones(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $db         = Database::conexion();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');
        $mcId       = (int)($_GET['mc_id']      ?? 0);
        $periodoId  = (int)($_GET['periodo_id'] ?? 0);

        // Año académico con selector (mismo patrón que Planilla)
        [$anios, $anioActivo, $anioId, $anioSeleccionado] = $this->seleccionarAnio();

        // Filtro por docente (solo admin), igual que Planilla
        $filtroProfesorId = $esAdmin ? (int)($_GET['profesor_id'] ?? 0) : $profesorId;
        $profesores       = $esAdmin ? (new Profesor())->listarDocentes() : [];

        $sqlC = "SELECT mc.id, m.nombre AS materia, m.nombre AS materia_nombre,
                        g.nombre AS grado_nombre, c.seccion, e.nombre AS especialidad_nombre,
                        g.ciclo, g.orden AS grado_orden,
                        CONCAT(p.apellido, ', ', p.nombre) AS profesor_nombre,
                        (SELECT MAX(aa.fecha) FROM anotaciones_anecdoticas aa
                          WHERE aa.materia_curso_id = mc.id) AS ultima_actualizacion
                 FROM materia_curso mc
                 JOIN cursos c ON c.id = mc.curso_id
                 JOIN materias m ON m.id = mc.materia_id
                 JOIN profesores p ON p.id = mc.profesor_id
                 LEFT JOIN grados g ON g.id = c.grado_id
                 LEFT JOIN especialidades e ON e.id = c.especialidad_id
                 WHERE c.anio_academico_id = ?";
        $paramsC = [$anioId];
        if (!$esAdmin) {
            $sqlC .= " AND mc.profesor_id = ?";
            $paramsC[] = $profesorId;
        } elseif ($filtroProfesorId > 0) {
            $sqlC .= " AND mc.profesor_id = ?";
            $paramsC[] = $filtroProfesorId;
        }
        $sqlC .= " ORDER BY g.orden, g.nombre, e.nombre, c.seccion, m.nombre";
        $stmtC = $db->prepare($sqlC);
        $stmtC->execute($paramsC);
        $cursos = $stmtC->fetchAll();

        if ($mcId > 0 && !$esAdmin) {
            $permitidos = array_map('intval', array_column($cursos, 'id'));
            if (!in_array($mcId, $permitidos, true)) { $mcId = 0; }
        }

        // Cargar periodos del año activo para el filtro por registro
        $stmtP = $db->prepare("SELECT * FROM periodos_anecdoticos WHERE anio_academico_id = ? ORDER BY numero");
        $stmtP->execute([$anioId]);
        $periodos = $stmtP->fetchAll();

        $periodoActual = null;
        foreach ($periodos as $p) {
            if ((int)$p['id'] === $periodoId) { $periodoActual = $p; break; }
        }

        $alumnos        = [];
        $anotacionesMap = [];
        $cursoActual    = null;
        $etapas         = [];

        if ($mcId > 0) {
            foreach ($cursos as $c) {
                if ((int)$c['id'] === $mcId) { $cursoActual = $c; break; }
            }

            $stEt = $db->prepare("
                SELECT etapa, MIN(fecha_inicio) AS fecha_inicio, MAX(fecha_fin) AS fecha_fin
                FROM periodos_anecdoticos
                WHERE anio_academico_id = ?
                GROUP BY etapa ORDER BY etapa
            ");
            $stEt->execute([$anioId]);
            $rawEt = $stEt->fetchAll();
            $nombresEt = [1 => '1ra Etapa', 2 => '2da Etapa'];
            $etapas = array_map(fn($r) => [
                'etapa'       => (int)$r['etapa'],
                'nombre'      => $nombresEt[(int)$r['etapa']] ?? ('Etapa ' . $r['etapa']),
                'fecha_inicio'=> $r['fecha_inicio'],
                'fecha_fin'   => $r['fecha_fin'],
            ], $rawEt);

            $stmtA = $db->prepare("
                SELECT DISTINCT a.id, a.nombre_completo, a.nombre_registro
                FROM resultado_etapa re
                JOIN etapas et ON et.id = re.etapa_id
                JOIN alumnos a ON a.id = re.alumno_id
                WHERE et.materia_curso_id = ?
                ORDER BY COALESCE(NULLIF(a.nombre_registro,''), a.nombre_completo)
            ");
            $stmtA->execute([$mcId]);
            $alumnos = $stmtA->fetchAll();

            if ($periodoActual) {
                $stmtAn = $db->prepare("
                    SELECT * FROM anotaciones_anecdoticas
                    WHERE materia_curso_id = ?
                      AND fecha BETWEEN ? AND ?
                    ORDER BY fecha DESC, id DESC
                ");
                $stmtAn->execute([$mcId, $periodoActual['fecha_inicio'], $periodoActual['fecha_fin']]);
            } else {
                $stmtAn = $db->prepare("
                    SELECT * FROM anotaciones_anecdoticas
                    WHERE materia_curso_id = ?
                    ORDER BY fecha DESC, id DESC
                ");
                $stmtAn->execute([$mcId]);
            }
            foreach ($stmtAn->fetchAll() as $an) {
                $anotacionesMap[(int)$an['alumno_id']][] = $an;
            }
        }

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/registros/anotaciones.php';
    }

    public function anotacionGuardar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $alumnoId  = (int)($_POST['alumno_id']        ?? 0);
        $mcId      = (int)($_POST['materia_curso_id'] ?? 0);
        $periodoId = (int)($_POST['periodo_id']       ?? 0);
        $tipo      = trim($_POST['tipo']              ?? '');
        $fecha     = trim($_POST['fecha']             ?? '');
        $texto     = trim($_POST['texto']             ?? '');
        $signoRaw  = $_POST['signo'] ?? '';

        $tiposConSigno = ['responsabilidad', 'integracion'];
        $signo = null;
        if (in_array($tipo, $tiposConSigno, true) && $signoRaw !== '') {
            $signo = $signoRaw === '1' ? 1 : 0;
        }

        $redir = "/registros/anotaciones?mc_id=$mcId" . ($periodoId ? "&periodo_id=$periodoId" : '');

        if (!$alumnoId || !$mcId || $tipo === '' || $fecha === '') {
            $this->flash('error', 'Faltan datos para guardar la anotación.');
            $this->redirigir($redir);
        }

        if (!$this->tienePermiso('gestionar_cursos')) {
            $profesorId = $this->profesorIdEfectivo();
            $chk = Database::conexion()->prepare('SELECT id FROM materia_curso WHERE id = ? AND profesor_id = ?');
            $chk->execute([$mcId, $profesorId]);
            if (!$chk->fetchColumn()) {
                $this->flash('error', 'No tenés acceso a esa asignación.');
                $this->redirigir('/registros/anotaciones');
            }
        }

        Database::conexion()->prepare(
            'INSERT INTO anotaciones_anecdoticas (alumno_id, materia_curso_id, tipo, signo, fecha, texto)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$alumnoId, $mcId, $tipo, $signo, $fecha, $texto]);

        $this->flash('ok', 'Anotación guardada.');
        $this->redirigir($redir);
    }

    public function anotacionEliminar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $id        = (int)($_POST['id']         ?? 0);
        $mcId      = (int)($_POST['mc_id']      ?? 0);
        $periodoId = (int)($_POST['periodo_id'] ?? 0);
        $redir     = "/registros/anotaciones?mc_id=$mcId" . ($periodoId ? "&periodo_id=$periodoId" : '');

        if ($id > 0) {
            $db = Database::conexion();
            if (!$this->tienePermiso('gestionar_cursos')) {
                $profesorId = $this->profesorIdEfectivo();
                $chk = $db->prepare('
                    SELECT aa.id FROM anotaciones_anecdoticas aa
                    JOIN materia_curso mc ON mc.id = aa.materia_curso_id
                    WHERE aa.id = ? AND mc.profesor_id = ?
                ');
                $chk->execute([$id, $profesorId]);
                if (!$chk->fetchColumn()) {
                    $this->flash('error', 'No tenés permiso para eliminar esa anotación.');
                    $this->redirigir($redir);
                }
            }
            $db->prepare('DELETE FROM anotaciones_anecdoticas WHERE id = ?')->execute([$id]);
            $this->flash('ok', 'Anotación eliminada.');
        }
        $this->redirigir($redir);
    }

    public function importar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        if (isset($_GET['cancelar'])) {
            unset($_SESSION['ra_import']);
            $this->redirigir('/registros/importar');
        }

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');

        $cursos  = (new MateriaCurso())->listarPorAnio($anioId, $esAdmin ? null : $profesorId);

        // Períodos (registros) del año activo, para elegir a cuál corresponde el PDF
        $stP = $db->prepare('SELECT * FROM periodos_anecdoticos WHERE anio_academico_id = ? ORDER BY numero');
        $stP->execute([$anioId]);
        $periodos = $stP->fetchAll();

        $preview = $_SESSION['ra_import'] ?? null;
        $existentes   = 0;
        $alumnosCurso = [];
        if ($preview) {
            $stEx = $db->prepare('SELECT COUNT(*) FROM anotaciones_anecdoticas WHERE materia_curso_id = ?');
            $stEx->execute([$preview['mc_id']]);
            $existentes = (int)$stEx->fetchColumn();

            $stAl = $db->prepare(
                "SELECT DISTINCT a.id, a.nombre_completo, a.nombre_registro
                 FROM resultado_etapa re
                 JOIN etapas et ON et.id = re.etapa_id
                 JOIN alumnos a ON a.id = re.alumno_id
                 WHERE et.materia_curso_id = ?
                 ORDER BY COALESCE(NULLIF(a.nombre_registro,''), a.nombre_completo)"
            );
            $stAl->execute([$preview['mc_id']]);
            $alumnosCurso = $stAl->fetchAll();
        }

        // Cuántas anotaciones del PDF caen en cada registro (para importar de a uno)
        $conteoPorPeriodo = [];
        if ($preview) {
            foreach ($periodos as $p) {
                $c = 0;
                foreach ($preview['filas'] as $f) {
                    if (!$f['alumno_id']) continue; // solo las que se podrían importar
                    foreach ($f['anotaciones'] ?? [] as $an) {
                        if (!empty($an['fecha'])
                            && $an['fecha'] >= $p['fecha_inicio']
                            && $an['fecha'] <= $p['fecha_fin']) {
                            $c++;
                        }
                    }
                }
                $conteoPorPeriodo[(int)$p['id']] = $c;
            }
        }

        $flash   = $this->getFlash();

        require __DIR__ . '/../Vistas/registros/importar.php';
    }

    public function verificacion(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $resultado = null;
        if (isset($_SESSION['ra_verif'])) {
            $resultado = $_SESSION['ra_verif'];
            unset($_SESSION['ra_verif']);
        }

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/registros/verificacion.php';
    }

    public function verificarProcesar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $texto = trim($_POST['texto_extraido'] ?? '');
        if ($texto === '') {
            $this->flash('error', 'No se recibió texto del PDF.');
            $this->redirigir('/registros/verificacion');
        }

        $filas = $this->parsearTextoRegistro($texto);

        $ausenciasTipos = ['ausencia', 'ausencia_justificada', 'ausencia_injustificada', 'ausencia_comunicada'];
        $conflictos     = [];
        $totalAnots     = 0;

        foreach ($filas as $fila) {
            $totalAnots += count($fila['anotaciones']);
            $porFecha = [];
            foreach ($fila['anotaciones'] as $an) {
                $porFecha[$an['fecha']][] = $an;
            }
            foreach ($porFecha as $fecha => $anns) {
                $tipos = array_column($anns, 'tipo');
                $tieneAusencia = !empty(array_filter($tipos, fn($t) => in_array($t, $ausenciasTipos)));
                $tieneOtro     = !empty(array_filter($tipos, fn($t) => !in_array($t, $ausenciasTipos)));
                if ($tieneAusencia && $tieneOtro) {
                    $conflictos[] = [
                        'nombre'      => $fila['nombre'],
                        'fecha'       => $fecha,
                        'anotaciones' => $anns,
                    ];
                }
            }
        }

        usort($conflictos, fn($a, $b) => strcmp($a['nombre'], $b['nombre']) ?: strcmp($a['fecha'], $b['fecha']));

        $_SESSION['ra_verif'] = [
            'ts'          => time(),
            'total_alumnos' => count($filas),
            'total_anots'   => $totalAnots,
            'conflictos'    => $conflictos,
        ];

        $this->redirigir('/registros/verificacion');
    }

    public function importarProcesar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId  = (int)($_POST['mc_id'] ?? 0);
        $texto = trim($_POST['texto_extraido'] ?? '');
        $tipo  = in_array($_POST['tipo'] ?? '', ['registro', 'teams']) ? $_POST['tipo'] : 'registro';

        if (!$mcId || $texto === '') {
            $this->flash('error', 'Seleccioná un curso y un archivo.');
            $this->redirigir('/registros/importar');
        }
        if (!$this->puedeAccederCurso($mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/registros/importar');
        }

        $parsed      = $this->parsearTextoRegistro($texto);
        $filas       = $this->matchearAlumnos($parsed, $mcId, Database::conexion(), $tipo);
        $numArchivos = max(1, (int)($_POST['num_archivos'] ?? 1));

        $_SESSION['ra_import'] = ['mc_id' => $mcId, 'tipo' => $tipo, 'ts' => time(), 'filas' => $filas, 'num_archivos' => $numArchivos];
        $this->redirigir('/registros/importar');
    }

    public function importarConfirmar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $data = $_SESSION['ra_import'] ?? null;
        if (!$data || time() - ($data['ts'] ?? 0) > 1800) {
            $this->flash('error', 'La sesión expiró. Volvé a subir el archivo.');
            $this->redirigir('/registros/importar');
        }

        $mcId  = (int)$data['mc_id'];
        $tipo  = $data['tipo'] ?? 'registro';
        if (!$this->puedeAccederCurso($mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/registros/importar');
        }

        // Registro (período) al que corresponde el PDF: existente o nuevo.
        // La validación va antes de tocar la base; si falla, vuelve al preview (sigue en sesión).
        $anioId     = $this->anioActivoId();
        $periodoSel = $_POST['periodo_id'] ?? '';
        if ($periodoSel === '') {
            $this->flash('error', 'Elegí a qué registro corresponde el PDF antes de confirmar.');
            $this->redirigir('/registros/importar');
        }
        $nvEtapa = $nvFi = $nvFf = null;
        if ($periodoSel === 'nuevo') {
            $nvEtapa = (int)($_POST['etapa'] ?? 1) === 2 ? 2 : 1;
            $nvFi    = trim($_POST['fecha_inicio'] ?? '');
            $nvFf    = trim($_POST['fecha_fin'] ?? '');
            if ($nvFi === '' || $nvFf === '' || $nvFf < $nvFi) {
                $this->flash('error', 'Completá las fechas del nuevo registro (la de fin no puede ser anterior a la de inicio).');
                $this->redirigir('/registros/importar');
            }
        }

        $db    = Database::conexion();
        $db->beginTransaction();
        try {

        // Resolver el período (crear si es nuevo) y usar SUS fechas como rango del registro
        if ($periodoSel === 'nuevo') {
            $stMax = $db->prepare('SELECT COALESCE(MAX(numero), 0) FROM periodos_anecdoticos WHERE anio_academico_id = ?');
            $stMax->execute([$anioId]);
            $numero = (int)$stMax->fetchColumn() + 1;
            $db->prepare('INSERT INTO periodos_anecdoticos (anio_academico_id, numero, etapa, fecha_inicio, fecha_fin) VALUES (?, ?, ?, ?, ?)')
               ->execute([$anioId, $numero, $nvEtapa, $nvFi, $nvFf]);
            $fechaMin = $nvFi; $fechaMax = $nvFf;
        } else {
            $stPer = $db->prepare('SELECT fecha_inicio, fecha_fin FROM periodos_anecdoticos WHERE id = ? AND anio_academico_id = ?');
            $stPer->execute([(int)$periodoSel, $anioId]);
            $per = $stPer->fetch();
            if (!$per) { throw new RuntimeException('El registro seleccionado no existe.'); }
            $fechaMin = $per['fecha_inicio']; $fechaMax = $per['fecha_fin'];
        }

        // Borra solo las anotaciones que caen en el rango de fechas de ese registro
        $db->prepare('DELETE FROM anotaciones_anecdoticas WHERE materia_curso_id = ? AND fecha BETWEEN ? AND ?')
           ->execute([$mcId, $fechaMin, $fechaMax]);
        $stmt  = $db->prepare(
            'INSERT INTO anotaciones_anecdoticas (alumno_id, materia_curso_id, tipo, signo, fecha, texto)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmtNR = $db->prepare(
            "UPDATE alumnos SET nombre_registro = ? WHERE id = ? AND (nombre_registro IS NULL OR nombre_registro = '')"
        );
        $manualMatch = $_POST['manual_match'] ?? [];
        $count = 0;
        foreach ($data['filas'] as $i => $fila) {
            $alumnoId = $fila['alumno_id'];
            if (!$alumnoId && isset($manualMatch[$i]) && (int)$manualMatch[$i] > 0) {
                $alumnoId = (int)$manualMatch[$i];
            }
            if (!$alumnoId) continue;
            $fila['alumno_id'] = $alumnoId;
            // Al importar el Registro oficial, guardar el nombre del PDF como nombre_registro
            if ($tipo === 'registro' && !empty($fila['nombre_pdf'])) {
                $nombreReg = ucwords(mb_strtolower($fila['nombre_pdf'], 'UTF-8'));
                $stmtNR->execute([$nombreReg, $fila['alumno_id']]);
            }
            foreach ($fila['anotaciones'] as $an) {
                // Importar solo las anotaciones que caen dentro del registro elegido
                if (empty($an['fecha']) || $an['fecha'] < $fechaMin || $an['fecha'] > $fechaMax) {
                    continue;
                }
                $stmt->execute([$fila['alumno_id'], $mcId, $an['tipo'], $an['signo'], $an['fecha'], $an['texto']]);
                $count++;
            }
        }

        $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('error', 'La importación falló y no se modificó ningún dato. Reintentá.');
            $this->redirigir('/registros/importar');
        }

        unset($_SESSION['ra_import']);
        $this->flash('ok', "$count anotaciones importadas.");
        $this->redirigir("/registros/anotaciones?mc_id=$mcId");
    }

    private function extraerTextoPdfNativo(string $pdf): ?string
    {
        if (!$pdf) return null;

        // Texto plano: no es PDF
        if (!str_starts_with($pdf, '%PDF')) {
            return strlen(trim($pdf)) > 20 ? $pdf : null;
        }

        $texto = '';

        // Extraer todos los streams del PDF
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m);
        foreach ($m[1] as $rawStream) {
            // Intentar descomprimir (FlateDecode = deflate crudo)
            $dec = @gzinflate($rawStream);
            if (!$dec) $dec = @gzuncompress($rawStream);
            if (!$dec) $dec = $rawStream;

            // Sólo procesar streams de contenido (tienen operadores de texto)
            if (strpos($dec, ' Tj') === false && strpos($dec, ' TJ') === false) continue;

            // Extraer texto de bloques BT...ET
            preg_match_all('/BT\s+(.*?)\s+ET/s', $dec, $bt);
            foreach ($bt[1] as $bloque) {
                // (texto) Tj
                preg_match_all('/\(((?:[^()\\\\]|\\\\[\s\S])*)\)\s+Tj/', $bloque, $tj);
                foreach ($tj[1] as $s) {
                    $texto .= $this->desPdf($s);
                }
                // [(texto...)] TJ
                preg_match_all('/\[(.*?)\]\s+TJ/s', $bloque, $TJ);
                foreach ($TJ[1] as $arr) {
                    preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/', $arr, $strs);
                    foreach ($strs[1] as $s) {
                        $texto .= $this->desPdf($s);
                    }
                }
                $texto .= "\n";
            }
        }

        // Convertir de WinAnsi si hace falta
        if ($texto && !mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }

        return strlen(trim($texto)) > 20 ? $texto : null;
    }

    private function desPdf(string $s): string
    {
        return preg_replace_callback('/\\\\(\d{1,3})|\\\\(.)/', function ($m) {
            if ($m[1] !== '') return chr(octdec($m[1]));
            return match($m[2]) {
                'n' => "\n", 'r' => "\r", 't' => "\t",
                '(' => '(', ')' => ')', '\\' => '\\',
                default => '',
            };
        }, $s);
    }

    /**
     * Normaliza espacios y aplica "sentence case": minúsculas, pero con mayúscula
     * al inicio y después de cada punto/interrogación/exclamación (UTF-8).
     */
    private function sentenceCase(string $s): string
    {
        $s = mb_strtolower(preg_replace('/\s+/', ' ', trim($s)), 'UTF-8');
        if ($s === '') return '';
        // Primera letra en mayúscula
        $s = mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($s, 1, null, 'UTF-8');
        // Primera letra después de . ! ? … (seguidos de espacio) en mayúscula
        return preg_replace_callback(
            '/([.!?…]\s+)(\p{L})/u',
            fn($m) => $m[1] . mb_strtoupper($m[2], 'UTF-8'),
            $s
        );
    }

    private function parsearTextoRegistro(string $texto): array
    {
        $tiposMap = [
            'AUSENCIA JUSTIFICADA'   => ['clave' => 'ausencia_justificada',   'signo' => false],
            'AUSENCIA INJUSTIFICADA' => ['clave' => 'ausencia_injustificada', 'signo' => false],
            'AUSENCIA COMUNICADA'    => ['clave' => 'ausencia_comunicada',    'signo' => false],
            'LLEGADAS TARDIAS'       => ['clave' => 'llegada_tardia',         'signo' => false],
            'RESPONSABILIDAD'        => ['clave' => 'responsabilidad',        'signo' => true],
            'INTEGRACION'            => ['clave' => 'integracion',            'signo' => true],
            'AUSENCIAS'              => ['clave' => 'ausencia',               'signo' => false],
            'OBSERVACIONES'          => ['clave' => 'observacion',            'signo' => false],
            'ENTREVISTAS'            => ['clave' => 'entrevista',             'signo' => false],
        ];

        $lineas   = preg_split('/\r?\n/', $texto);
        $result   = [];
        $idx      = -1;
        $anActual = null;

        $flush = function () use (&$result, &$idx, &$anActual) {
            if ($anActual !== null && $idx >= 0) {
                // Red de seguridad: quitar la cola de encabezado/pie de curso que el PDF
                // a veces pega al texto (ej. "... Primer Curso A - Bata 4 Todos 2026").
                // Patrón específico (curso + sección + Bata/Todos/año) para no tocar texto real.
                $t = preg_replace(
                    '/\s*(Primer|Segundo|Tercer|Cuarto|S[eé]ptimo|Octavo|Noveno)\s+Curso\s+[A-Z]\b.*\b(Bata|Todos|20\d{2})\b.*$/iu',
                    '', $anActual['texto']
                );
                $t = preg_replace('/\s*\bTodos\s+20\d{2}\s*$/iu', '', $t);
                // El PDF suele venir TODO EN MAYÚSCULAS → "Mayúscula inicial, resto minúscula"
                $anActual['texto'] = $this->sentenceCase($t);
                $result[$idx]['anotaciones'][] = $anActual;
                $anActual = null;
            }
        };

        for ($li = 0, $total = count($lineas); $li < $total; $li++) {
            $raw   = $lineas[$li];
            $linea = trim($raw);
            if ($linea === '') continue;

            // Skip noise lines
            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4},/', $linea)) continue;
            if (preg_match('/^(FECHA\s+MATERIA|Verificaci|Grado\/Curso:|©|https?:\/\/)/', $linea)) continue;
            // Encabezado/pie del registro (curso · sección · año) — no es una anotación
            if (preg_match('/^(Primer|Segundo|Tercer|Cuarto|S[eé]ptimo|Octavo|Noveno)\s+Curso\s+[A-Z]\b.*\b(Bata|Todos|20\d{2})\b/iu', $linea)) continue;
            if (preg_match('/^Todos\s+20\d{2}\b/iu', $linea)) continue;

            // Student delimiter: WORD NAME WORD
            if (preg_match('/^WORD\s+(.+?)\s+WORD\s*$/', $linea, $m)) {
                $flush();
                $idx++;
                $result[$idx] = ['nombre' => preg_replace('/\s+/', ' ', trim($m[1])), 'anotaciones' => []];
                continue;
            }

            // TOTAL [extra_name_words] REGISTRO
            if (preg_match('/^TOTAL\s+(.*?)\s*REGISTRO\s*$/', $linea, $m)) {
                $extra = preg_replace('/\s+/', ' ', trim($m[1]));
                if ($extra !== '' && $idx >= 0) {
                    $result[$idx]['nombre'] .= ' ' . $extra;
                }
                continue;
            }

            // Annotation line: starts with date (d/m/yy or dd/mm/yyyy)
            if (preg_match('/^\s*(\d{1,2}\/\d{1,2}\/\d{2,4})\s+(.+)$/', $linea, $m)) {
                $flush();
                if ($idx < 0) continue;

                // Normalizar partes de la fecha (soporte día/mes sin cero y año de 2 dígitos)
                $pf = explode('/', $m[1]);
                $pf[0] = str_pad($pf[0], 2, '0', STR_PAD_LEFT);
                $pf[1] = str_pad($pf[1], 2, '0', STR_PAD_LEFT);
                if (strlen($pf[2] ?? '') <= 2) $pf[2] = '20' . ($pf[2] ?? '');
                $fecha = DateTime::createFromFormat('d/m/Y', implode('/', $pf));
                if (!$fecha) continue;

                // Buscar el keyword de tipo por palabras (sin importar cuántas palabras ocupa la materia)
                $origWords = preg_split('/\s+/', trim($m[2]));
                $normWords = array_map(fn($w) => $this->normStr($w), $origWords);

                $tipoInfo  = null;
                $descWords = [];
                foreach ($tiposMap as $label => $info) {
                    $labelParts = explode(' ', $label);
                    $lc = count($labelParts);
                    for ($wi = 0; $wi <= count($normWords) - $lc; $wi++) {
                        if (array_slice($normWords, $wi, $lc) === $labelParts) {
                            $tipoInfo  = $info;
                            $descWords = array_slice($origWords, $wi + $lc);
                            break 2;
                        }
                    }
                }

                // Si no encontró el tipo completo, buscar parcial: la segunda palabra puede estar
                // en la línea siguiente (PDF.js la separa porque el texto ajusta dentro de la celda)
                if (!$tipoInfo) {
                    foreach ($tiposMap as $label => $info) {
                        $lp = explode(' ', $label);
                        if (count($lp) < 2) continue;
                        for ($wi = 0; $wi < count($normWords); $wi++) {
                            if ($normWords[$wi] !== $lp[0]) continue;
                            // Buscar en la próxima línea no-vacía
                            for ($pi = $li + 1; $pi < $total; $pi++) {
                                $pLinea = trim($lineas[$pi]);
                                if ($pLinea === '') continue;
                                // No consumir marcadores estructurales ni otra fila de anotación
                                if (preg_match('/^(WORD\s|TOTAL\s|\d{1,2}\/\d{1,2}\/)/', $pLinea)) break;
                                $pNorm = preg_split('/\s+/', $this->normStr($pLinea));
                                if (array_slice($pNorm, 0, count($lp) - 1) === array_slice($lp, 1)) {
                                    $tipoInfo  = $info;
                                    $descWords = array_slice($origWords, $wi + 1);
                                    $li = $pi; // consumir la línea siguiente
                                }
                                break;
                            }
                            if ($tipoInfo) break;
                        }
                        if ($tipoInfo) break;
                    }
                }

                if (!$tipoInfo) continue;

                $desc = implode(' ', $descWords);

                // Strip trailing POSITIVO + VERIFICADO (tokens S o N)
                $signo = null;
                if (preg_match('/^(.*?)\s+([SN])\s+[SN]\s*$/s', $desc, $pm)) {
                    $desc  = trim($pm[1]);
                    if ($tipoInfo['signo']) $signo = $pm[2] === 'S' ? 1 : 0;
                } elseif (preg_match('/^([SN])\s+[SN]\s*$/', $desc, $pm)) {
                    $desc  = '';
                    if ($tipoInfo['signo']) $signo = $pm[1] === 'S' ? 1 : 0;
                }

                $anActual = ['fecha' => $fecha->format('Y-m-d'), 'tipo' => $tipoInfo['clave'], 'texto' => $desc, 'signo' => $signo];
                continue;
            }

            // Continuation of description
            if ($anActual !== null) {
                $anActual['texto'] .= ' ' . $linea;
            }
        }
        $flush();

        return $result;
    }

    private function normCoincide(string $a, string $b): bool
    {
        $wa = array_values(array_filter(explode(' ', $a)));
        $wb = array_values(array_filter(explode(' ', $b)));
        if (empty($wa) || empty($wb)) return false;
        // Todas las palabras del nombre más corto deben aparecer en el más largo
        [$corto, $largo] = count($wa) <= count($wb) ? [$wa, $wb] : [$wb, $wa];
        return count(array_intersect($corto, $largo)) === count($corto);
    }

    private function normStr(string $s): string
    {
        $s = mb_strtoupper($s, 'UTF-8');
        $s = str_replace(
            ['Á','É','Í','Ó','Ú','Ü','Ñ','À','È','Ì','Ò','Ù','Ä','Ë','Ï','Ö',
             'á','é','í','ó','ú','ü','ñ','à','è','ì','ò','ù','ä','ë','ï','ö'],
            ['A','E','I','O','U','U','N','A','E','I','O','U','A','E','I','O',
             'A','E','I','O','U','U','N','A','E','I','O','U','A','E','I','O'],
            $s
        );
        // Eliminar puntuación y cualquier char no-letra — resuelve doble coma, truncados, etc.
        $s = preg_replace('/[^A-Z ]/u', ' ', $s);
        return preg_replace('/\s+/', ' ', trim($s));
    }

    private function matchearAlumnos(array $parsed, int $mcId, PDO $db, string $tipo = 'registro'): array
    {
        $buildIdx = function(array $rows): array {
            $idx = [];
            foreach ($rows as $al) {
                $n1 = $this->normStr($al['nombre_completo']);
                $idx[$n1] = $al;
                if (!empty($al['nombre_registro'])) {
                    $n2 = $this->normStr($al['nombre_registro']);
                    if ($n2 !== $n1) $idx[$n2] = $al;
                }
            }
            return $idx;
        };

        // Alumnos del curso (via resultado_etapa), con nombre_registro si existe
        $stmt = $db->prepare("
            SELECT DISTINCT a.id, a.nombre_completo, a.nombre_registro
            FROM resultado_etapa re
            JOIN etapas et ON et.id = re.etapa_id
            JOIN alumnos a ON a.id = re.alumno_id
            WHERE et.materia_curso_id = ?
        ");
        $stmt->execute([$mcId]);
        $enCurso = $buildIdx($stmt->fetchAll());

        // Fallback: todos los alumnos de la BD
        $todos = $buildIdx($db->query(
            "SELECT id, nombre_completo, nombre_registro FROM alumnos ORDER BY nombre_completo"
        )->fetchAll());

        $resultado = [];
        foreach ($parsed as $est) {
            $normPdf = $this->normStr($est['nombre']);
            $match   = null;

            // 1. Exacta en curso
            $match = $enCurso[$normPdf] ?? null;

            // 2. Parcial en curso (palabras del nombre más corto deben aparecer en el más largo)
            if (!$match) {
                foreach ($enCurso as $norm => $al) {
                    if ($this->normCoincide($norm, $normPdf)) {
                        $match = $al; break;
                    }
                }
            }

            // 3. Exacta en todos
            if (!$match) $match = $todos[$normPdf] ?? null;

            // 4. Parcial en todos
            if (!$match) {
                foreach ($todos as $norm => $al) {
                    if ($this->normCoincide($norm, $normPdf)) {
                        $match = $al; break;
                    }
                }
            }

            $nombreMostrar = $match
                ? ($match['nombre_registro'] ?: $match['nombre_completo'])
                : null;

            $resultado[] = [
                'nombre_pdf'  => $est['nombre'],
                'alumno_id'   => $match ? (int)$match['id'] : null,
                'alumno_db'   => $nombreMostrar,
                'anotaciones' => $est['anotaciones'],
            ];
        }

        return $resultado;
    }

    public function datosEliminar(): void
    {
        $this->requirePermiso('gestionar_cursos');

        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            Database::conexion()->prepare('DELETE FROM periodos_anecdoticos WHERE id = ?')->execute([$id]);
            $this->flash('ok', 'Registro eliminado.');
        }
        $this->redirigir('/registros/datos');
    }

    // ── Biblioteca de anotaciones ──────────────────────────────────────

    public function biblioteca(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $profesorId = $this->profesorIdEfectivo();

        $stmt = Database::conexion()->prepare(
            'SELECT * FROM biblioteca_anotaciones WHERE profesor_id = ? ORDER BY tipo, signo DESC, texto'
        );
        $stmt->execute([$profesorId]);

        $grupos = [
            'responsabilidad_1' => [],
            'responsabilidad_0' => [],
            'integracion_1'     => [],
            'integracion_0'     => [],
        ];
        foreach ($stmt->fetchAll() as $row) {
            $key = $row['tipo'] . '_' . (int)$row['signo'];
            if (array_key_exists($key, $grupos)) {
                $grupos[$key][] = $row;
            }
        }

        // Registros (períodos) del año activo, para poder sincronizar de a uno
        $stP = Database::conexion()->prepare(
            'SELECT * FROM periodos_anecdoticos WHERE anio_academico_id = ? ORDER BY numero'
        );
        $stP->execute([$this->anioActivoId()]);
        $periodos = $stP->fetchAll();

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/registros/biblioteca.php';
    }

    public function bibliotecaGuardar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $profesorId = $this->profesorIdEfectivo();
        $id    = (int)($_POST['id']    ?? 0);
        $tipo  = $_POST['tipo']  ?? '';
        $signo = (int)($_POST['signo'] ?? 0);
        $texto = trim($_POST['texto']  ?? '');

        if (!in_array($tipo, ['responsabilidad', 'integracion'], true) || $texto === '') {
            $this->flash('error', 'Completá todos los campos.');
            $this->redirigir('/registros/biblioteca');
        }
        $signo = $signo === 1 ? 1 : 0;

        $db = Database::conexion();
        if ($id > 0) {
            $db->prepare('UPDATE biblioteca_anotaciones SET tipo=?, signo=?, texto=? WHERE id=? AND profesor_id=?')
               ->execute([$tipo, $signo, $texto, $id, $profesorId]);
            $this->flash('ok', 'Anotación actualizada.');
        } else {
            $db->prepare('INSERT INTO biblioteca_anotaciones (profesor_id, tipo, signo, texto) VALUES (?, ?, ?, ?)')
               ->execute([$profesorId, $tipo, $signo, $texto]);
            $this->flash('ok', 'Anotación agregada a la biblioteca.');
        }

        $this->redirigir('/registros/biblioteca');
    }

    public function bibliotecaEliminar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $profesorId = $this->profesorIdEfectivo();
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            Database::conexion()->prepare('DELETE FROM biblioteca_anotaciones WHERE id=? AND profesor_id=?')
                ->execute([$id, $profesorId]);
            $this->flash('ok', 'Anotación eliminada.');
        }
        $this->redirigir('/registros/biblioteca');
    }

    public function bibliotecaSincronizar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->esAdmin();
        $db = Database::conexion();

        // Registro (período) elegido para acotar la sincronización (0 = todos)
        $periodoId = (int)($_POST['periodo_id'] ?? 0);
        $fechaMin  = $fechaMax = null;
        if ($periodoId > 0) {
            $stP = $db->prepare('SELECT fecha_inicio, fecha_fin FROM periodos_anecdoticos WHERE id = ? AND anio_academico_id = ?');
            $stP->execute([$periodoId, $this->anioActivoId()]);
            if ($per = $stP->fetch()) { $fechaMin = $per['fecha_inicio']; $fechaMax = $per['fecha_fin']; }
        }
        $filtroFecha = ($fechaMin && $fechaMax) ? ' AND aa.fecha BETWEEN ? AND ?' : '';

        if ($esAdmin) {
            // Admin ve todas las anotaciones del sistema
            $sql = "SELECT DISTINCT aa.tipo, aa.signo, aa.texto
                    FROM anotaciones_anecdoticas aa
                    WHERE aa.tipo IN ('responsabilidad','integracion')
                      AND aa.signo IS NOT NULL
                      AND aa.texto IS NOT NULL AND aa.texto != ''" . $filtroFecha . "
                    ORDER BY aa.tipo, aa.signo, aa.texto";
            $params = $filtroFecha ? [$fechaMin, $fechaMax] : [];
        } else {
            // Docente: solo anotaciones de sus cursos
            $sql = "SELECT DISTINCT aa.tipo, aa.signo, aa.texto
                    FROM anotaciones_anecdoticas aa
                    JOIN materia_curso mc ON mc.id = aa.materia_curso_id
                    WHERE mc.profesor_id = ?
                      AND aa.tipo IN ('responsabilidad','integracion')
                      AND aa.signo IS NOT NULL
                      AND aa.texto IS NOT NULL AND aa.texto != ''" . $filtroFecha . "
                    ORDER BY aa.tipo, aa.signo, aa.texto";
            $params = $filtroFecha ? [$profesorId, $fechaMin, $fechaMax] : [$profesorId];
        }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $candidatas = $stmt->fetchAll();

        $existentes = [];
        $stEx = $db->prepare('SELECT tipo, signo, texto FROM biblioteca_anotaciones WHERE profesor_id = ?');
        $stEx->execute([$profesorId]);
        foreach ($stEx->fetchAll() as $row) {
            $existentes[$row['tipo'] . '_' . (int)$row['signo']][] = mb_strtolower(trim($row['texto']), 'UTF-8');
        }

        $insertStmt = $db->prepare('INSERT INTO biblioteca_anotaciones (profesor_id, tipo, signo, texto) VALUES (?, ?, ?, ?)');
        $agregadas  = 0;
        $omitidas   = 0;

        foreach ($candidatas as $c) {
            $key    = $c['tipo'] . '_' . (int)$c['signo'];
            $textoN = mb_strtolower(trim($c['texto']), 'UTF-8');
            $similar = false;
            foreach ($existentes[$key] ?? [] as $textoE) {
                similar_text($textoN, $textoE, $pct);
                if ($pct >= 85) { $similar = true; break; }
            }
            if (!$similar) {
                $insertStmt->execute([$profesorId, $c['tipo'], (int)$c['signo'], $this->sentenceCase($c['texto'])]);
                $existentes[$key][] = $textoN;
                $agregadas++;
            } else {
                $omitidas++;
            }
        }

        $msg = $agregadas === 0
            ? 'No se encontraron textos nuevos para agregar.'
            : "$agregadas texto" . ($agregadas !== 1 ? 's' : '') . " agregado" . ($agregadas !== 1 ? 's' : '') . " a la biblioteca";
        if ($omitidas > 0) {
            $msg .= ", $omitidas omitido" . ($omitidas !== 1 ? 's' : '') . " por similitud";
        }
        $this->flash('ok', $msg . '.');
        $this->redirigir('/registros/biblioteca');
    }

    /**
     * Re-normaliza (sentence case) los textos ya guardados: las anotaciones del
     * docente (o todas si es admin) y sus textos de biblioteca. Una sola vez.
     */
    public function normalizarTextos(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->esAdmin();
        $db = Database::conexion();

        $db->beginTransaction();
        try {
            // ── Anotaciones ──
            if ($esAdmin) {
                $stA = $db->query("SELECT id, texto FROM anotaciones_anecdoticas WHERE texto IS NOT NULL AND texto != ''");
                $filasA = $stA->fetchAll();
            } else {
                $stA = $db->prepare("
                    SELECT aa.id, aa.texto
                    FROM anotaciones_anecdoticas aa
                    JOIN materia_curso mc ON mc.id = aa.materia_curso_id
                    WHERE mc.profesor_id = ? AND aa.texto IS NOT NULL AND aa.texto != ''
                ");
                $stA->execute([$profesorId]);
                $filasA = $stA->fetchAll();
            }
            $updA = $db->prepare('UPDATE anotaciones_anecdoticas SET texto = ? WHERE id = ?');
            $nA = 0;
            foreach ($filasA as $r) {
                $nuevo = $this->sentenceCase($r['texto']);
                if ($nuevo !== $r['texto']) { $updA->execute([$nuevo, (int)$r['id']]); $nA++; }
            }

            // ── Biblioteca del docente ──
            $stB = $db->prepare('SELECT id, texto FROM biblioteca_anotaciones WHERE profesor_id = ?');
            $stB->execute([$profesorId]);
            $updB = $db->prepare('UPDATE biblioteca_anotaciones SET texto = ? WHERE id = ? AND profesor_id = ?');
            $nB = 0;
            foreach ($stB->fetchAll() as $r) {
                $nuevo = $this->sentenceCase($r['texto']);
                if ($nuevo !== $r['texto']) { $updB->execute([$nuevo, (int)$r['id'], $profesorId]); $nB++; }
            }

            $db->commit();
            $this->flash('ok', "Textos corregidos: $nA anotacion" . ($nA !== 1 ? 'es' : '')
                . " y $nB de la biblioteca.");
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('error', 'No se pudieron corregir los textos. Reintentá.');
        }

        $this->redirigir('/registros/biblioteca');
    }

    public function bibliotecaExportar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $profesorId = $this->profesorIdEfectivo();
        $tipo  = $_GET['tipo']  ?? '';
        $signo = isset($_GET['signo']) ? (int)$_GET['signo'] : -1;

        if (!in_array($tipo, ['responsabilidad', 'integracion'], true) || !in_array($signo, [0, 1], true)) {
            $this->redirigir('/registros/biblioteca');
        }

        $stmt = Database::conexion()->prepare(
            'SELECT texto FROM biblioteca_anotaciones WHERE profesor_id=? AND tipo=? AND signo=? ORDER BY texto'
        );
        $stmt->execute([$profesorId, $tipo, $signo]);
        $textos = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $nombreCat = match(true) {
            $tipo === 'responsabilidad' && $signo === 1 => 'Responsabilidad_Positiva',
            $tipo === 'responsabilidad' && $signo === 0 => 'Responsabilidad_Negativa',
            $tipo === 'integracion'     && $signo === 1 => 'Integracion_Positiva',
            default                                     => 'Integracion_Negativa',
        };

        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="Biblioteca_' . $nombreCat . '.txt"');
        echo implode("\n\n", $textos);
        exit;
    }
}
