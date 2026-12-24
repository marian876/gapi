<?php

class ControladorAsignaciones extends ControladorBase
{
    private AnioAcademico $modeloAnio;
    private Curso         $modeloCurso;
    private Materia       $modeloMateria;
    private Profesor      $modeloProfesor;

    public function __construct()
    {
        $this->modeloAnio     = new AnioAcademico();
        $this->modeloCurso    = new Curso();
        $this->modeloMateria  = new Materia();
        $this->modeloProfesor = new Profesor();
    }

    private function urlVer(int $mcId, string $tab, int $anioId): string
    {
        $from = $_SESSION['ver_origen'] ?? '';
        return "/asignaciones/ver?id={$mcId}&tab={$tab}&anio_id={$anioId}" . ($from ? "&from={$from}" : "");
    }

    public function planilla(): void
    {
        $this->requireAuth();
        $verComo    = $_SESSION['ver_como'] ?? null;
        $profesorId = $verComo !== null ? (int)($verComo['profesor_id'] ?? 0) : (int)($_SESSION['profesor_id'] ?? 0);
        $esAdmin    = $verComo === null && $this->tienePermiso('gestionar_cursos');
        extract($this->contextoLista($profesorId, $esAdmin));
        require __DIR__ . '/../Vistas/asignaciones/planilla.php';
    }

    public function lista(): void
    {
        $this->requireAuth();
        $profesorId = (int)($_SESSION['profesor_id'] ?? 0);
        $esAdmin    = $this->tienePermiso('gestionar_cursos');
        extract($this->contextoLista($profesorId, $esAdmin));
        require __DIR__ . '/../Vistas/asignaciones/lista.php';
    }

    private function contextoLista(int $sesionProfesorId, bool $esAdmin): array
    {
        [$anios, $anioActivo, $anioId, $anioSeleccionado] = $this->seleccionarAnio($this->modeloAnio);
        $filtroProfesorId = $esAdmin ? (int) ($_GET['profesor_id'] ?? 0) : $sesionProfesorId;
        $asignaciones     = $anioId ? $this->modeloCurso->listarAsignacionesPorAnio($anioId, $filtroProfesorId) : [];
        $secciones        = $anioId ? $this->modeloCurso->listarSeccionesPorAnio($anioId) : [];
        $profesores       = $esAdmin ? $this->modeloProfesor->listarDocentes() : [];
        $flash            = $this->getFlash();
        return compact('anios', 'anioActivo', 'anioId', 'anioSeleccionado', 'filtroProfesorId',
                       'asignaciones', 'secciones', 'profesores', 'flash', 'esAdmin', 'sesionProfesorId');
    }

    /**
     * Devuelve en JSON, para varias asignaciones a la vez, el registro (Nombre + TP)
     * de una etapa puntual. Usado por los botones R1/R2 de la vista Planilla para
     * copiar el registro de todos los cursos listados de un saque.
     */
    public function registroMultiple(): void
    {
        $this->requireAuth();
        header('Content-Type: application/json; charset=utf-8');

        $etapaNum = (int) ($_GET['etapa'] ?? 1);
        if (!in_array($etapaNum, [1, 2], true)) $etapaNum = 1;
        $ids = array_filter(array_map('intval', explode(',', (string) ($_GET['ids'] ?? ''))));

        $modeloEtapa    = new Etapa();
        $modeloTarea    = new Tarea();
        $modeloResEtapa = new ResultadoEtapa();
        $modeloAlumno   = new Alumno();

        $resultado = [];
        foreach ($ids as $mcId) {
            if (!$this->puedeAccederCurso($mcId)) continue;
            $asignacion = $this->modeloCurso->buscarAsignacionPorId($mcId);
            if (!$asignacion) continue;

            $etapas = $modeloEtapa->asegurarEtapas($mcId);
            $etapa  = $etapas[$etapaNum - 1] ?? null;
            if (!$etapa) continue;

            $tareas = $modeloTarea->listarPorEtapa($etapa['id'], 0);
            $max    = array_sum(array_column(
                array_filter($tareas, fn($t) => !empty($t['categoria']) && ($t['cuenta_puntaje'] ?? 1)),
                'puntaje_maximo'
            ));

            $alumnos    = $modeloAlumno->listarPorCursoAdmin($asignacion['curso_id']);
            $resultados = $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapa['id'], 0));

            $filas = [];
            foreach ($alumnos as $al) {
                $r = $resultados[$al['id']] ?? null;
                $filas[] = [
                    $al['nombre_completo'],
                    $r ? (string) min((int) $r['puntaje_total'], $max) : '–',
                ];
            }

            $tituloSeccion = seccionCorta($asignacion['grado_nombre'], $asignacion['seccion'], $asignacion['especialidad_nombre'] ?? null);
            $resultado[] = [
                'titulo' => trim(($asignacion['materia_nombre'] ?? '') . ' — ' . $tituloSeccion . ' · ' . ($etapa['nombre'] ?? "Etapa {$etapaNum}")),
                'max'    => (string) $max,
                'filas'  => $filas,
            ];
        }

        echo json_encode($resultado);
    }

    public function crear(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId    = (int) ($_POST['curso_id']    ?? 0);
        $materiaId  = (int) ($_POST['materia_id']  ?? 0);
        $profesorId = (int) ($_POST['profesor_id'] ?? 0);
        $anioId     = (int) ($_POST['anio_id']     ?? 0);

        if (!$cursoId || !$materiaId || !$profesorId) {
            $this->flash('error', 'Seleccioná sección, materia y docente.');
            $this->redirigir('/asignaciones?anio_id=' . $anioId);
        }

        try {
            $this->modeloCurso->crearAsignacion($cursoId, $materiaId, $profesorId);
            $this->flash('exito', 'Asignación guardada correctamente.');
        } catch (\Exception $e) {
            $this->flash('error', 'Esa materia ya está asignada en esa sección.');
        }
        $this->redirigir('/asignaciones?anio_id=' . $anioId);
    }

    public function editarForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_GET['id']      ?? 0);
        $anioId = (int) ($_GET['anio_id'] ?? 0);

        $asignacion = $this->modeloCurso->buscarAsignacionPorId($id);
        if (!$asignacion) {
            $this->flash('error', 'Asignación no encontrada.');
            $this->redirigir('/asignaciones?anio_id=' . $anioId);
        }

        $anioId    = $anioId ?: (int) $asignacion['anio_academico_id'];
        $materias  = $this->modeloMateria->listarTodas();
        $profesores = $this->modeloProfesor->listarDocentes();
        $flash     = $this->getFlash();

        require __DIR__ . '/../Vistas/asignaciones/editar.php';
    }

    public function editarGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id         = (int) ($_POST['id']          ?? 0);
        $materiaId  = (int) ($_POST['materia_id']  ?? 0);
        $profesorId = (int) ($_POST['profesor_id'] ?? 0);
        $anioId     = (int) ($_POST['anio_id']     ?? 0);

        if (!$id || !$materiaId || !$profesorId) {
            $this->flash('error', 'Seleccioná materia y docente.');
            $this->redirigir('/asignaciones/editar?id=' . $id . '&anio_id=' . $anioId);
        }

        try {
            $this->modeloCurso->actualizarAsignacion($id, $materiaId, $profesorId);
            $this->flash('exito', 'Asignación actualizada.');
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->flash('error', 'Esa materia ya está asignada en esa sección.');
            } else {
                $this->flash('error', 'Error: ' . $e->getMessage());
            }
            $this->redirigir('/asignaciones/editar?id=' . $id . '&anio_id=' . $anioId);
        }
        $this->redirigir('/asignaciones?anio_id=' . $anioId);
    }

    public function eliminar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_POST['id']      ?? 0);
        $anioId = (int) ($_POST['anio_id'] ?? 0);
        $this->modeloCurso->eliminarAsignacion($id);
        $this->flash('exito', 'Asignación eliminada.');
        $this->redirigir('/asignaciones?anio_id=' . $anioId);
    }

    public function toggleActivo(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_POST['id']      ?? 0);
        $anioId = (int) ($_POST['anio_id'] ?? 0);
        $this->modeloCurso->toggleActivoAsignacion($id);
        $this->flash('exito', 'Estado de la asignación actualizado.');
        $this->redirigir('/asignaciones?anio_id=' . $anioId);
    }

    // ── Vista de calificaciones ──────────────────────────────────────────────

    public function ver(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $verComo = $_SESSION['ver_como'] ?? null;
        $esAdmin = !$verComo && $this->tienePermiso('gestionar_cursos');

        // Guardar origen en sesión para preservarlo a través de acciones (importar, guardar, etc.)
        if (isset($_GET['from'])) {
            $_SESSION['ver_origen'] = $_GET['from'];
        }
        $from      = $_SESSION['ver_origen'] ?? '';
        $urlVolver = ($from === 'planilla' || !$esAdmin) ? '/planilla' : '/asignaciones';

        $id     = (int) ($_GET['id']      ?? 0);
        $anioId = (int) ($_GET['anio_id'] ?? 0);
        $tabExplicito = isset($_GET['tab']);
        $tab    = $_GET['tab'] ?? 'final';
        if (!in_array($tab, ['final', 'etapa1', 'etapa2'], true)) $tab = 'final';

        // Si no se eligió pestaña, abrir en la etapa activa (según fecha de los períodos)
        if (!$tabExplicito) {
            $anioParaEtapa = $anioId ?: (int)($this->modeloAnio->obtenerActivo()['id'] ?? 0);
            if ($anioParaEtapa) {
                $stmtEt = Database::conexion()->prepare("
                    SELECT etapa, MIN(fecha_inicio) AS ini, MAX(fecha_fin) AS fin
                    FROM periodos_anecdoticos
                    WHERE anio_academico_id = ?
                    GROUP BY etapa
                ");
                $stmtEt->execute([$anioParaEtapa]);
                $hoy = date('Y-m-d');
                $etapaActiva = 0; $maxIniciada = 0;
                foreach ($stmtEt->fetchAll() as $row) {
                    $et = (int)$row['etapa'];
                    if ($row['ini'] && $row['ini'] <= $hoy) $maxIniciada = max($maxIniciada, $et);
                    if ($row['ini'] && $row['fin'] && $hoy >= $row['ini'] && $hoy <= $row['fin']) $etapaActiva = $et;
                }
                $etapaDefecto = $etapaActiva ?: $maxIniciada;
                if ($etapaDefecto === 1)      $tab = 'etapa1';
                elseif ($etapaDefecto >= 2)   $tab = 'etapa2';
            }
        }

        $asignacion = $this->modeloCurso->buscarAsignacionPorId($id);
        if (!$asignacion) {
            $this->flash('error', 'Asignación no encontrada.');
            $this->redirigir($urlVolver . '?anio_id=' . $anioId);
        }
        if (!$this->puedeAccederCurso($id)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir($urlVolver . '?anio_id=' . $anioId);
        }

        $modeloEtapa    = new Etapa();
        $modeloTarea    = new Tarea();
        $modeloCal      = new Calificacion();
        $modeloAlumno   = new Alumno();
        $modeloResEtapa = new ResultadoEtapa();

        $etapas  = $modeloEtapa->asegurarEtapas($id);
        $alumnos = $modeloAlumno->listarPorCursoAdmin($asignacion['curso_id']);

        $etapa1 = $etapas[0] ?? null;
        $etapa2 = $etapas[1] ?? null;

        // Las tareas vinculadas con EduMeg se actualizan al abrir la planilla
        $avisoEduMeg = null;
        $etapasVisibles = $tab === 'final' ? [$etapa1, $etapa2] : [$tab === 'etapa1' ? $etapa1 : $etapa2];
        foreach (array_filter($etapasVisibles) as $e) {
            $avisoEduMeg = $this->sincronizarEduMeg((int)$e['id'], (int)$asignacion['curso_id']) ?? $avisoEduMeg;
        }

        if ($tab === 'final') {
            $res1    = $etapa1 ? $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapa1['id'], 0)) : [];
            $res2    = $etapa2 ? $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapa2['id'], 0)) : [];
            $tareas1 = $etapa1 ? $modeloTarea->listarPorEtapa($etapa1['id'], 0) : [];
            $tareas2 = $etapa2 ? $modeloTarea->listarPorEtapa($etapa2['id'], 0) : [];
            $max1    = array_sum(array_column($tareas1, 'puntaje_maximo'));
            $max2    = array_sum(array_column($tareas2, 'puntaje_maximo'));
            $maxCP1  = array_sum(array_column(array_filter($tareas1, fn($t) => $t['categoria'] === 'CP'), 'puntaje_maximo'));
            $maxCI1  = array_sum(array_column(array_filter($tareas1, fn($t) => $t['categoria'] === 'CI'), 'puntaje_maximo'));
            $maxCD1  = array_sum(array_column(array_filter($tareas1, fn($t) => $t['categoria'] === 'CD'), 'puntaje_maximo'));
            $maxCP2  = array_sum(array_column(array_filter($tareas2, fn($t) => $t['categoria'] === 'CP'), 'puntaje_maximo'));
            $maxCI2  = array_sum(array_column(array_filter($tareas2, fn($t) => $t['categoria'] === 'CI'), 'puntaje_maximo'));
            $maxCD2  = array_sum(array_column(array_filter($tareas2, fn($t) => $t['categoria'] === 'CD'), 'puntaje_maximo'));
            $anioNum = (int)($asignacion['anio'] ?? date('Y'));
            $resFinal = $this->indexarPorAlumno((new ResultadoFinal())->listarPorMateriaCurso($asignacion['id'], $anioNum));
        } else {
            $etapaActual = ($tab === 'etapa1') ? $etapa1 : $etapa2;
            $tareas      = $etapaActual ? $modeloTarea->listarPorEtapa($etapaActual['id'], 0) : [];
            $grid        = $etapaActual ? $modeloCal->listarGridPorEtapa($etapaActual['id']) : [];
            $resultados  = $etapaActual ? $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapaActual['id'], 0)) : [];
            // Tareas auxiliares (categoria='') o excluidas del total (cuenta_puntaje=0) no se suman
            $maxTotal    = array_sum(array_column(array_filter($tareas, fn($t) => !empty($t['categoria']) && ($t['cuenta_puntaje'] ?? 1)), 'puntaje_maximo'));
            // En etapa2: cargar notas de etapa1 para marcar alumnos con nota 1
            $notasEtapa1 = [];
            if ($tab === 'etapa2' && $etapa1) {
                foreach ($modeloResEtapa->listarPorEtapa($etapa1['id'], 0) as $r) {
                    $notasEtapa1[(int)$r['alumno_id']] = (int)$r['nota'];
                }
            }
        }

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/asignaciones/ver.php';
    }

    public function guardarGrilla(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId    = (int) ($_POST['mc_id']    ?? 0);
        $etapaId = (int) ($_POST['etapa_id'] ?? 0);
        $anioId  = (int) ($_POST['anio_id']  ?? 0);
        $tab     = $_POST['tab'] ?? 'etapa1';
        $puntos  = $_POST['puntos'] ?? [];

        $esXhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if (!$this->puedeAccederEtapa($etapaId) || !$this->etapaEnCurso($etapaId, $mcId)) {
            if ($esXhr) $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla');
        }
        // curso_id derivado del servidor (no se confía en el POST)
        $cursoId = (int) ($this->modeloCurso->buscarAsignacionPorId($mcId)['curso_id'] ?? 0);

        $modeloTarea    = new Tarea();
        $modeloCal      = new Calificacion();
        $modeloAlumno   = new Alumno();
        $modeloResEtapa = new ResultadoEtapa();

        $tareas   = $modeloTarea->listarPorEtapa($etapaId, 0);
        $alumnos  = $modeloAlumno->listarPorCursoAdmin($cursoId);
        $maxTotal = array_sum(array_column(
            array_filter($tareas, fn($t) => !empty($t['categoria']) && ($t['cuenta_puntaje'] ?? 1)),
            'puntaje_maximo'
        ));
        $cpPost  = $_POST['cp']  ?? [];
        $ciPost  = $_POST['ci']  ?? [];
        $cdPost  = $_POST['cd']  ?? [];
        $rPost   = $_POST['r']   ?? [];
        $iPost   = $_POST['i']   ?? [];
        $obsPost = $_POST['obs'] ?? [];
        $valCond = ['', 'I', 'A', 'B', 'MB', 'E'];

        foreach ($alumnos as $a) {
            $alumnoId = (int) $a['id'];
            $autoCP = $autoCI = $autoCD = 0;

            foreach ($tareas as $t) {
                $tareaId = (int) $t['id'];
                $pts     = (int) ($puntos[$alumnoId][$tareaId] ?? 0);
                $pts     = max(0, $pts);
                $modeloCal->guardarPuntos($tareaId, $alumnoId, $pts);

                if (!($t['cuenta_puntaje'] ?? 1)) continue;
                if ($t['categoria'] === 'CP')       $autoCP += $pts;
                elseif ($t['categoria'] === 'CI')   $autoCI += $pts;
                elseif ($t['categoria'] === 'CD')   $autoCD += $pts;
            }

            // Usar CP/CI/CD del POST si el JS los incluyó; fallback a los calculados de tareas
            $cp = isset($cpPost[$alumnoId]) && $cpPost[$alumnoId] !== '' ? max(0, (int)$cpPost[$alumnoId]) : $autoCP;
            $ci = isset($ciPost[$alumnoId]) && $ciPost[$alumnoId] !== '' ? max(0, (int)$ciPost[$alumnoId]) : $autoCI;
            $cd = isset($cdPost[$alumnoId]) && $cdPost[$alumnoId] !== '' ? max(0, (int)$cdPost[$alumnoId]) : $autoCD;

            $total = $cp + $ci + $cd;
            $nota  = $maxTotal > 0 ? Escala::calcularNota($total, $maxTotal) : 1;

            $obs = trim($obsPost[$alumnoId] ?? '');
            $modeloResEtapa->guardar([
                'alumno_id'     => $alumnoId,
                'etapa_id'      => $etapaId,
                'cp_obtenido'   => $cp,
                'ci_obtenido'   => $ci,
                'cd_obtenido'   => $cd,
                'puntaje_total' => $total,
                'nota'          => $nota,
                'observacion'   => $obs !== '' ? $obs : null,
            ], 0);

            // Guardar Responsabilidad e Integración si vienen en el POST
            $rVal = in_array($rPost[$alumnoId] ?? '', $valCond, true) ? ($rPost[$alumnoId] ?: null) : null;
            $iVal = in_array($iPost[$alumnoId] ?? '', $valCond, true) ? ($iPost[$alumnoId] ?: null) : null;
            if (array_key_exists($alumnoId, $rPost) || array_key_exists($alumnoId, $iPost)) {
                $modeloResEtapa->guardarCondicionantes($alumnoId, $etapaId, $rVal, $iVal);
            }
        }

        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            $this->jsonRespuesta(true);
        }
        $this->flash('exito', 'Calificaciones guardadas correctamente.');
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    public function agregarTarea(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId    = (int) ($_POST['mc_id']         ?? 0);
        $etapaId = (int) ($_POST['etapa_id']       ?? 0);
        $anioId  = (int) ($_POST['anio_id']        ?? 0);
        $tab     = $_POST['tab']                    ?? 'etapa1';
        $nombre  = trim($_POST['nombre']            ?? '');
        $cat     = $_POST['categoria']              ?? 'CP';
        $puntaje = (int) ($_POST['puntaje_maximo']  ?? 0);

        if (!$this->puedeAccederEtapa($etapaId) || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla');
        }
        if (!$nombre || $puntaje < 0 || !in_array($cat, ['CP','CI','CD',''], true)) {
            $this->flash('error', 'Completá todos los campos de la tarea.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $modeloTarea = new Tarea();
        $modeloTarea->crear([
            'etapa_id'       => $etapaId,
            'nombre'         => $nombre,
            'categoria'      => $cat,
            'puntaje_maximo' => $puntaje,
            'origen'         => 'manual',
        ], 0);

        $this->flash('exito', 'Tarea agregada.');
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    public function eliminarTareas(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId    = (int) ($_POST['mc_id']    ?? 0);
        $etapaId = (int) ($_POST['etapa_id'] ?? 0);
        $anioId  = (int) ($_POST['anio_id']  ?? 0);
        $tab     = $_POST['tab'] ?? 'etapa1';
        $ids     = array_map('intval', $_POST['ids'] ?? []);

        if (empty($ids)) {
            $this->flash('error', 'No seleccionaste ninguna tarea.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $modeloTarea = new Tarea();
        foreach ($ids as $id) {
            // Solo borra tareas que pertenezcan a una asignación del usuario
            if ($id > 0 && $this->puedeAccederTarea($id)) $modeloTarea->eliminar($id);
        }

        $this->recalcularResultadosEtapa($etapaId, (new Curso())->buscarAsignacionPorId($mcId)['curso_id'] ?? 0);

        $n = count($ids);
        $this->flash('exito', "{$n} tarea" . ($n > 1 ? 's eliminadas' : ' eliminada') . ' correctamente.');
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    public function eliminarTarea(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId    = (int) ($_POST['mc_id']    ?? 0);
        $tareaId = (int) ($_POST['tarea_id'] ?? 0);
        $anioId  = (int) ($_POST['anio_id']  ?? 0);
        $tab     = $_POST['tab'] ?? 'etapa1';

        if (!$this->puedeAccederTarea($tareaId)) {
            $this->flash('error', 'No tenés acceso a esa tarea.');
            $this->redirigir('/planilla');
        }
        if ($tareaId) {
            $info = $this->cursoYEtapaDeTarea($tareaId);
            (new Tarea())->eliminar($tareaId);
            if ($info) {
                $this->recalcularResultadosEtapa((int) $info['etapa_id'], (int) $info['curso_id']);
            }
        }

        $this->flash('exito', 'Tarea eliminada.');
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    public function editarTarea(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $tareaId     = (int) ($_POST['tarea_id']      ?? 0);
        $mcId        = (int) ($_POST['mc_id']          ?? 0);
        $anioId      = (int) ($_POST['anio_id']        ?? 0);
        $tab         = $_POST['tab']                    ?? 'etapa1';
        $nombre      = trim($_POST['nombre']            ?? '');
        $nombreCorto = trim($_POST['nombre_corto']      ?? '') ?: null;
        $max         = (int) ($_POST['puntaje_maximo']  ?? 0);
        $cat         = $_POST['categoria']              ?? 'CP';

        if (!$this->puedeAccederTarea($tareaId)) {
            $this->flash('error', 'No tenés acceso a esa tarea.');
            $this->redirigir('/planilla');
        }
        if ($tareaId && $nombre && $max >= 0 && in_array($cat, ['CP','CI','CD',''], true)) {
            (new Tarea())->actualizar($tareaId, $nombre, $nombreCorto, $max, $cat);
            $info = $this->cursoYEtapaDeTarea($tareaId);
            if ($info) {
                $this->recalcularResultadosEtapa((int) $info['etapa_id'], (int) $info['curso_id']);
            }
            $this->flash('exito', 'Tarea actualizada.');
        } else {
            $this->flash('error', 'Datos inválidos.');
        }

        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    public function toggleCuentaPuntaje(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        header('Content-Type: application/json');

        $tareaId = (int) ($_POST['tarea_id'] ?? 0);
        $cuenta  = (bool)(int)($_POST['cuenta'] ?? 1);

        if (!$tareaId) { echo json_encode(['ok' => false]); return; }
        if (!$this->puedeAccederTarea($tareaId)) { echo json_encode(['ok' => false, 'error' => 'sin_acceso']); return; }

        (new Tarea())->actualizarCuentaPuntaje($tareaId, $cuenta);

        $info = $this->cursoYEtapaDeTarea($tareaId);
        if ($info) {
            $this->recalcularResultadosEtapa((int) $info['etapa_id'], (int) $info['curso_id']);
        }

        echo json_encode(['ok' => true]);
    }

    public function guardarObservacionEtapa(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        header('Content-Type: application/json');

        $alumnoId = (int)($_POST['alumno_id'] ?? 0);
        $etapaId  = (int)($_POST['etapa_id']  ?? 0);
        $obs      = trim($_POST['observacion'] ?? '');

        if (!$alumnoId || !$etapaId) { echo json_encode(['ok' => false]); return; }
        if (!$this->puedeAccederEtapa($etapaId)) { echo json_encode(['ok' => false, 'error' => 'sin_acceso']); return; }

        Database::conexion()->prepare(
            'INSERT INTO resultado_etapa
                 (alumno_id, etapa_id, cp_obtenido, ci_obtenido, cd_obtenido, puntaje_total, observacion)
             VALUES (?, ?, 0, 0, 0, 0, ?)
             ON DUPLICATE KEY UPDATE observacion = VALUES(observacion)'
        )->execute([$alumnoId, $etapaId, $obs !== '' ? $obs : null]);

        echo json_encode(['ok' => true]);
    }

    public function guardarFinal(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId     = (int) ($_POST['mc_id']     ?? 0);
        $etapa1Id = (int) ($_POST['etapa1_id'] ?? 0);
        $etapa2Id = (int) ($_POST['etapa2_id'] ?? 0);
        $anioId   = (int) ($_POST['anio_id']   ?? 0);
        $anioNum  = (int) ($_POST['anio_num']  ?? date('Y'));

        $esXhr = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
        if (!$this->puedeAccederCurso($mcId)
            || !$this->etapaEnCurso($etapa1Id, $mcId)
            || !$this->etapaEnCurso($etapa2Id, $mcId)) {
            if ($esXhr) $this->jsonRespuesta(false, ['error' => 'sin_acceso']);
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla');
        }

        // curso_id derivado del servidor (no se confía en el POST)
        $cursoId  = (int) ($this->modeloCurso->buscarAsignacionPorId($mcId)['curso_id'] ?? 0);

        $modeloResEtapa = new ResultadoEtapa();
        $modeloResFinal = new ResultadoFinal();

        // Notas de etapa indexadas por alumno_id (tienen el campo alumno_id)
        $res1 = $etapa1Id ? $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapa1Id, 0)) : [];
        $res2 = $etapa2Id ? $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapa2Id, 0)) : [];

        $r1s  = $_POST['r1']       ?? [];
        $i1s  = $_POST['i1']       ?? [];
        $r2s  = $_POST['r2']       ?? [];
        $i2s  = $_POST['i2']       ?? [];
        $excs = $_POST['ex_compl'] ?? [];
        $exrs = $_POST['ex_regul'] ?? [];
        $obss = $_POST['obs']      ?? [];

        // listarPorCursoAdmin devuelve 'id', no 'alumno_id' → iterar directamente
        $alumnos = (new Alumno())->listarPorCursoAdmin($cursoId);

        foreach ($alumnos as $alumno) {
            $alumnoId = (int)$alumno['id'];

            if ($etapa1Id) {
                $modeloResEtapa->guardarCondicionantes($alumnoId, $etapa1Id, $r1s[$alumnoId] ?? null, $i1s[$alumnoId] ?? null);
            }
            if ($etapa2Id) {
                $modeloResEtapa->guardarCondicionantes($alumnoId, $etapa2Id, $r2s[$alumnoId] ?? null, $i2s[$alumnoId] ?? null);
            }

            $n1   = isset($res1[$alumnoId]) ? (int)$res1[$alumnoId]['nota'] : null;
            $n2   = isset($res2[$alumnoId]) ? (int)$res2[$alumnoId]['nota'] : null;
            $suma = ($n1 !== null && $n2 !== null) ? $n1 + $n2 : null;
            $nf   = self::calcularNotaFinal($n1, $n2);

            $toInt = fn($v) => ($v !== null && $v !== '') ? (int)$v : null;
            $toStr = fn($v) => ($v !== null && $v !== '') ? (string)$v : null;

            $modeloResFinal->guardar([
                'alumno_id'         => $alumnoId,
                'materia_curso_id'  => $mcId,
                'anio'              => $anioNum,
                'suma_calific'      => $suma,
                'nota_final'        => $nf,
                'ex_complementario' => $toInt($excs[$alumnoId] ?? null),
                'ex_regular'        => $toInt($exrs[$alumnoId] ?? null),
                'observaciones'     => $toStr($obss[$alumnoId] ?? null),
            ]);
        }

        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
            $this->jsonRespuesta(true);
        }
        $this->flash('exito', 'Planilla final guardada.');
        $this->redirigir($this->urlVer($mcId, 'final', $anioId));
    }

    public function exportarFinal(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $id     = (int) ($_GET['id']      ?? 0);
        $anioId = (int) ($_GET['anio_id'] ?? 0);

        if (!$this->puedeAccederCurso($id)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion  = $this->obtenerAsignacionOFallar($id, '/planilla?anio_id=' . $anioId);
        $etapas      = (new Etapa())->asegurarEtapas($id);
        $alumnos     = (new Alumno())->listarPorCursoAdmin($asignacion['curso_id']);
        $etapa1      = $etapas[0] ?? null;
        $etapa2      = $etapas[1] ?? null;
        $resEtapa    = new ResultadoEtapa();
        $modeloTarea = new Tarea();

        $res1    = $etapa1 ? $this->indexarPorAlumno($resEtapa->listarPorEtapa($etapa1['id'], 0)) : [];
        $res2    = $etapa2 ? $this->indexarPorAlumno($resEtapa->listarPorEtapa($etapa2['id'], 0)) : [];
        $tareas1 = $etapa1 ? $modeloTarea->listarPorEtapa($etapa1['id'], 0) : [];
        $tareas2 = $etapa2 ? $modeloTarea->listarPorEtapa($etapa2['id'], 0) : [];

        $maxCP1 = array_sum(array_column(array_filter($tareas1, fn($t) => $t['categoria'] === 'CP'), 'puntaje_maximo'));
        $maxCI1 = array_sum(array_column(array_filter($tareas1, fn($t) => $t['categoria'] === 'CI'), 'puntaje_maximo'));
        $maxCD1 = array_sum(array_column(array_filter($tareas1, fn($t) => $t['categoria'] === 'CD'), 'puntaje_maximo'));
        $maxCP2 = array_sum(array_column(array_filter($tareas2, fn($t) => $t['categoria'] === 'CP'), 'puntaje_maximo'));
        $maxCI2 = array_sum(array_column(array_filter($tareas2, fn($t) => $t['categoria'] === 'CI'), 'puntaje_maximo'));
        $maxCD2 = array_sum(array_column(array_filter($tareas2, fn($t) => $t['categoria'] === 'CD'), 'puntaje_maximo'));

        $anioNum  = (int)($asignacion['anio'] ?? date('Y'));
        $resFinal = $this->indexarPorAlumno((new ResultadoFinal())->listarPorMateriaCurso($id, $anioNum));

        require_once __DIR__ . '/../lib/ExportadorXlsx.php';
        $x = new ExportadorXlsx();

        // Anchos de columna (col => ancho en caracteres)
        foreach ([1=>5,2=>32,3=>9,4=>9,5=>9,6=>10,7=>7,8=>6,9=>6,
                  10=>9,11=>9,12=>9,13=>10,14=>7,15=>6,16=>6,
                  17=>8,18=>8,19=>10,20=>10,21=>22] as $c => $w) {
            $x->colWidth($c, $w);
        }

        // ── Fila 1: Info ─────────────────────────────────────────────────
        $esp        = $asignacion['especialidad_nombre'] ? ' ' . $asignacion['especialidad_nombre'] : '';
        $cursoLabel = trim(($asignacion['grado_nombre'] ?? '') . $esp . ' ' . ($asignacion['seccion'] ?? ''));

        $x->str(1,  1, 'Asignatura:', 12);  $x->merge('A1:B1');
        $x->str(1,  3, $asignacion['materia_nombre'] ?? '', 13); $x->merge('C1:F1');
        $x->str(1,  7, 'Curso:', 12);        $x->merge('G1:H1');
        $x->str(1,  9, $cursoLabel, 13);    $x->merge('I1:J1');
        $x->str(1, 11, 'Año:', 12);
        $x->num(1, 12, $anioNum, 3);
        $x->str(1, 13, 'Profesor/a:', 12);  $x->merge('M1:N1');
        $x->str(1, 15, $asignacion['profesor_nombre'] ?? '', 13); $x->merge('O1:U1');

        // ── Fila 2: Encabezados principales ──────────────────────────────
        $x->str(2,  1, 'Nº', 1);                      $x->merge('A2:A5');
        $x->str(2,  2, 'Apellido(s) y Nombre(s)', 1); $x->merge('B2:B5');
        $x->str(2,  3, '1ra Etapa', 1);               $x->merge('C2:I2');
        $x->str(2, 10, '2da Etapa', 1);               $x->merge('J2:P2');
        $x->str(2, 17, 'SUMA CALIFIC', 1);            $x->merge('Q2:Q5');
        $x->str(2, 18, 'Nota Final', 1);              $x->merge('R2:R5');
        $x->str(2, 19, 'Ex. Compl.', 1);              $x->merge('S2:S5');
        $x->str(2, 20, 'Ex. Regul.', 1);              $x->merge('T2:T5');
        $x->str(2, 21, 'Observaciones', 1);           $x->merge('U2:U5');

        // ── Fila 3: Sub-encabezados ───────────────────────────────────────
        $x->str(3,  3, "C.Prio\n70%", 2);    $x->merge('C3:C4');
        $x->str(3,  4, "C.Inst\n15%", 2);    $x->merge('D3:D4');
        $x->str(3,  5, "C.Dep\n15%", 2);     $x->merge('E3:E4');
        $x->str(3,  6, "Puntaje\nTotal", 2); $x->merge('F3:F4');
        $x->str(3,  7, 'Calificación', 2);   $x->merge('G3:G4');
        $x->str(3,  8, "Cond.\nIntegr.", 2); $x->merge('H3:I3');
        $x->str(3, 10, "C.Prio\n70%", 2);    $x->merge('J3:J4');
        $x->str(3, 11, "C.Inst\n15%", 2);    $x->merge('K3:K4');
        $x->str(3, 12, "C.Dep\n15%", 2);     $x->merge('L3:L4');
        $x->str(3, 13, "Puntaje\nTotal", 2); $x->merge('M3:M4');
        $x->str(3, 14, 'Calificación', 2);   $x->merge('N3:N4');
        $x->str(3, 15, "Cond.\nIntegr.", 2); $x->merge('O3:P3');

        // ── Fila 4: R / I ─────────────────────────────────────────────────
        $x->str(4,  8, 'R', 14);  $x->merge('H4:H5');
        $x->str(4,  9, 'I', 14);  $x->merge('I4:I5');
        $x->str(4, 15, 'R', 14);  $x->merge('O4:O5');
        $x->str(4, 16, 'I', 14);  $x->merge('P4:P5');

        // ── Fila 5: Puntaje máximo ────────────────────────────────────────
        $x->num(5, 1, null, 5);
        $x->str(5, 2, 'Puntaje máximo', 5);
        $x->num(5,  3, $maxCP1 ?: null, 5);
        $x->num(5,  4, $maxCI1 ?: null, 5);
        $x->num(5,  5, $maxCD1 ?: null, 5);
        $x->num(5,  6, ($maxCP1+$maxCI1+$maxCD1) ?: null, 5);
        for ($c = 7;  $c <= 9;  $c++) $x->num(5, $c, null, 5);
        $x->num(5, 10, $maxCP2 ?: null, 5);
        $x->num(5, 11, $maxCI2 ?: null, 5);
        $x->num(5, 12, $maxCD2 ?: null, 5);
        $x->num(5, 13, ($maxCP2+$maxCI2+$maxCD2) ?: null, 5);
        for ($c = 14; $c <= 21; $c++) $x->num(5, $c, null, 5);

        // ── Filas de alumnos ──────────────────────────────────────────────
        $estiloNota = fn(?int $n): int => match($n) {
            1 => 6, 2 => 7, 3 => 8, 4 => 9, 5 => 10, default => 3
        };

        // Máximos por etapa y helper de tope: un valor no puede superar su máximo
        $max1 = $maxCP1 + $maxCI1 + $maxCD1;
        $max2 = $maxCP2 + $maxCI2 + $maxCD2;
        $cap  = fn(?int $v, int $m): ?int => ($v !== null && $m > 0) ? min($v, $m) : $v;

        $fila = 6;
        foreach ($alumnos as $idx => $alumno) {
            $aId = (int)$alumno['id'];
            $r1  = $res1[$aId]     ?? [];
            $r2  = $res2[$aId]     ?? [];
            $rf  = $resFinal[$aId] ?? [];

            $n1   = (isset($r1['nota'])  && $r1['nota']  !== null) ? (int)$r1['nota']  : null;
            $n2   = (isset($r2['nota'])  && $r2['nota']  !== null) ? (int)$r2['nota']  : null;
            $suma = (isset($rf['suma_calific']) && $rf['suma_calific'] !== null) ? (int)$rf['suma_calific'] : null;
            $nf   = (isset($rf['nota_final'])   && $rf['nota_final']   !== null) ? (int)$rf['nota_final']   : null;

            $nombre = $alumno['nombre_completo'] ?? '';

            $x->num($fila,  1, $idx + 1, 3);
            $x->str($fila,  2, $nombre, 4);
            $x->num($fila,  3, $cap(isset($r1['cp_obtenido'])   ? (int)$r1['cp_obtenido']   : null, $maxCP1), 3);
            $x->num($fila,  4, $cap(isset($r1['ci_obtenido'])   ? (int)$r1['ci_obtenido']   : null, $maxCI1), 3);
            $x->num($fila,  5, $cap(isset($r1['cd_obtenido'])   ? (int)$r1['cd_obtenido']   : null, $maxCD1), 3);
            $x->num($fila,  6, $cap(isset($r1['puntaje_total']) ? (int)$r1['puntaje_total'] : null, $max1), 3);
            $x->num($fila,  7, $n1, $estiloNota($n1));
            $x->str($fila,  8, $r1['responsabilidad'] ?? '', 3);
            $x->str($fila,  9, $r1['integracion']     ?? '', 3);
            $x->num($fila, 10, $cap(isset($r2['cp_obtenido'])   ? (int)$r2['cp_obtenido']   : null, $maxCP2), 3);
            $x->num($fila, 11, $cap(isset($r2['ci_obtenido'])   ? (int)$r2['ci_obtenido']   : null, $maxCI2), 3);
            $x->num($fila, 12, $cap(isset($r2['cd_obtenido'])   ? (int)$r2['cd_obtenido']   : null, $maxCD2), 3);
            $x->num($fila, 13, $cap(isset($r2['puntaje_total']) ? (int)$r2['puntaje_total'] : null, $max2), 3);
            $x->num($fila, 14, $n2, $estiloNota($n2));
            $x->str($fila, 15, $r2['responsabilidad'] ?? '', 3);
            $x->str($fila, 16, $r2['integracion']     ?? '', 3);
            $x->num($fila, 17, $suma, 11);
            $x->num($fila, 18, $nf,   $estiloNota($nf));
            $x->str($fila, 19, $rf['ex_complementario'] ?? '', 3);
            $x->str($fila, 20, $rf['ex_regular']        ?? '', 3);
            $x->str($fila, 21, $rf['observaciones']     ?? '', 4);

            $fila++;
        }

        $mat      = preg_replace('/[^A-Za-zÀ-ÿ0-9\s]/u', '', $asignacion['materia_nombre'] ?? 'Planilla');
        $filename = preg_replace('/\s+/', '_', "Final_{$cursoLabel}_{$mat}_{$anioNum}.xlsx");
        $x->download($filename);
    }

    public static function calcularNotaFinal(?int $n1, ?int $n2): ?int
    {
        if ($n1 === null || $n2 === null) return null;
        // Un 1 en la segunda etapa implica nota final 1, sin promediar
        if ($n2 === 1) return 1;
        return (int) round(($n1 + $n2) / 2);
    }

    // ── Exportar planilla de etapa ─────────────────────────────────────

    public function exportarEtapa(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $mcId    = (int) ($_GET['mc_id']    ?? 0);
        $etapaId = (int) ($_GET['etapa_id'] ?? 0);
        $anioId  = (int) ($_GET['anio_id']  ?? 0);
        $tab     = $_GET['tab'] ?? 'etapa1';

        if (!$this->puedeAccederCurso($mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion     = $this->obtenerAsignacionOFallar($mcId, '/planilla?anio_id=' . $anioId);
        $modeloTarea    = new Tarea();
        $modeloCal      = new Calificacion();
        $modeloAlumno   = new Alumno();
        $modeloResEtapa = new ResultadoEtapa();
        $modeloEtapa    = new Etapa();

        $etapas  = $modeloEtapa->asegurarEtapas($mcId);
        $etapa   = ($tab === 'etapa1') ? ($etapas[0] ?? null) : ($etapas[1] ?? null);
        $tareas  = $etapa ? $modeloTarea->listarPorEtapa($etapa['id'], 0) : [];
        $alumnos = $modeloAlumno->listarPorCursoAdmin($asignacion['curso_id']);
        $grid    = $etapa ? $modeloCal->listarGridPorEtapa($etapa['id']) : [];
        $resultados = $etapa ? $this->indexarPorAlumno($modeloResEtapa->listarPorEtapa($etapa['id'], 0)) : [];

        if (empty($tareas)) {
            $this->flash('error', 'No hay tareas para exportar.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        // Calcular máximos
        ['CP' => $maxCP, 'CI' => $maxCI, 'CD' => $maxCD, 'total' => $maxTotal] = $this->maxPorCategoria($tareas);

        $nTareas = count($tareas);
        $colCP   = $nTareas + 3;
        $colCI   = $nTareas + 4;
        $colCD   = $nTareas + 5;
        $colTot  = $nTareas + 6;
        $colNota = $nTareas + 7;
        $colR    = $nTareas + 8;
        $colI    = $nTareas + 9;

        $etapaNombre = $etapa['nombre'] ?? $tab;
        $anioNum     = (int)($asignacion['anio'] ?? date('Y'));
        $esp         = $asignacion['especialidad_nombre'] ? ' ' . $asignacion['especialidad_nombre'] : '';
        $cursoLabel  = trim(($asignacion['grado_nombre'] ?? '') . $esp . ' ' . ($asignacion['seccion'] ?? ''));
        $filename    = 'Planilla_' . str_replace(' ', '_', $cursoLabel) . '_' . str_replace(' ', '_', $asignacion['materia_nombre']) . '_' . $etapaNombre . '.xlsx';

        require_once __DIR__ . '/../lib/ExportadorXlsx.php';
        $x = new ExportadorXlsx();

        // Anchos de columna
        $x->colWidth(1, 5);
        $x->colWidth(2, 32);
        for ($c = 3; $c <= $nTareas + 2; $c++) {
            $x->colWidth($c, 4);   // columnas de tareas angostas (texto rotado)
        }
        for ($c = $colCP; $c <= $colNota; $c++) {
            $x->colWidth($c, 9);
        }
        $x->colWidth($colR, 5);
        $x->colWidth($colI, 5);

        // Altura de fila del encabezado (para texto rotado)
        $x->rowHeight(3, 90);

        // ── Letras de columnas clave ─────────────────────────────────────
        $letraNota = ExportadorXlsx::colLetra($colNota);
        $letraR    = ExportadorXlsx::colLetra($colR);
        $letraI    = ExportadorXlsx::colLetra($colI);

        // ── Fila 1: Info ─────────────────────────────────────────────────
        $x->str(1, 1, 'Asignatura:', 12);   $x->merge('A1:B1');
        $x->str(1, 3, $asignacion['materia_nombre'] ?? '', 13);  $x->merge('C1:H1');
        $x->str(1, 9,  'Curso:',    12);     $x->merge('I1:J1');
        $x->str(1, 11, $cursoLabel, 13);    $x->merge('K1:O1');
        $x->str(1, 16, 'Profesor:', 12);    $x->merge('P1:Q1');
        $x->str(1, 18, $asignacion['profesor_nombre'] ?? '', 13);
        if ($colNota > 19) {
            $x->merge('R1:' . ExportadorXlsx::colLetra($colNota - 1) . '1');
        }
        $x->str(1, $colNota, 'Año: ' . $anioNum, 13);
        $x->merge($letraNota . '1:' . $letraI . '1');

        // ── Fila 2: nombre de etapa (azul, fusionada de A a la última col) ──
        $x->str(2, 1, $etapaNombre, 1);
        $x->merge('A2:' . $letraI . '2');

        // ── Fila 3: Encabezados ─────────────────────────────────────────
        $x->str(3, 1, 'Nº', 1);                        $x->merge('A3:A4');
        $x->str(3, 2, 'Apellido(s) y Nombre(s)', 1);  $x->merge('B3:B4');
        foreach ($tareas as $ti => $t) {
            $nombreVisible = !empty($t['nombre_corto']) ? $t['nombre_corto'] : $t['nombre'];
            $x->str(3, $ti + 3, $nombreVisible, 16);   // rotado, SIN fusionar — fila 4 muestra máximos
        }
        $x->str(3, $colCP,   'CP',    1);
        $x->str(3, $colCI,   'CI',    1);
        $x->str(3, $colCD,   'CD',    1);
        $x->str(3, $colTot,  'Total', 1);
        $x->str(3, $colNota, 'Nota',            15);  $x->merge($letraNota . '3:' . $letraNota . '4');
        $x->str(3, $colR,    'Responsabilidad', 15);  $x->merge($letraR    . '3:' . $letraR    . '4');
        $x->str(3, $colI,    'Integración',     15);  $x->merge($letraI    . '3:' . $letraI    . '4');

        // ── Fila 4: Puntajes máximos ─────────────────────────────────────
        // A4/B4/Nota4/R4/I4 están dentro de merges pero necesitan estilo para
        // definir el borde inferior de cada celda combinada
        $x->num(4, 1, null, 1);           // A4: borde inferior del merge A3:A4
        $x->num(4, 2, null, 1);           // B4: borde inferior del merge B3:B4
        foreach ($tareas as $ti => $t) {
            $x->num(4, $ti + 3, (int)$t['puntaje_maximo'], 5);
        }
        $x->num(4, $colCP,   $maxCP,    5);
        $x->num(4, $colCI,   $maxCI,    5);
        $x->num(4, $colCD,   $maxCD,    5);
        $x->num(4, $colTot,  $maxTotal, 5);
        $x->num(4, $colNota, null, 15);   // borde inferior del merge Nota3:Nota4
        $x->num(4, $colR,    null, 15);   // borde inferior del merge R3:R4
        $x->num(4, $colI,    null, 15);   // borde inferior del merge I3:I4

        // ── Filas de alumnos (empiezan en fila 5) ───────────────────────
        $estiloNota = function(?int $n): int {
            return match ($n) { 1 => 6, 2 => 7, 3 => 8, 4 => 9, 5 => 10, default => 3 };
        };

        $fila = 5;
        foreach ($alumnos as $i => $a) {
            $alumnoId  = (int)$a['id'];
            $res       = $resultados[$alumnoId] ?? null;
            $tieneNota = $res && $res['nota'] !== null;

            $x->num($fila, 1, $i + 1, 3);
            $x->str($fila, 2, $a['nombre_completo'], 4);

            $cp = $ci = $cd = 0;
            foreach ($tareas as $ti => $t) {
                $pts = (int) round((float)($grid[$alumnoId][$t['id']] ?? 0));
                $x->num($fila, $ti + 3, $pts ?: null, 3);

                if ($t['categoria'] === 'CP')     $cp += $pts;
                elseif ($t['categoria'] === 'CI') $ci += $pts;
                elseif ($t['categoria'] === 'CD') $cd += $pts;
            }
            $total = $cp + $ci + $cd;
            $nota  = $tieneNota ? (int)$res['nota'] : ($maxTotal > 0 ? Escala::calcularNota($total, $maxTotal) : null);

            $x->num($fila, $colCP,   $cp    ?: null, 3);
            $x->num($fila, $colCI,   $ci    ?: null, 3);
            $x->num($fila, $colCD,   $cd    ?: null, 3);
            $x->num($fila, $colTot,  $total ?: null, 3);
            $x->num($fila, $colNota, $nota, $estiloNota($nota));
            $x->str($fila, $colR, $res['responsabilidad'] ?? '', 3);
            $x->str($fila, $colI, $res['integracion']     ?? '', 3);

            $fila++;
        }

        // ── Última fila: Tipo de capacidad ───────────────────────────────
        $x->num($fila, 1, null, 1);
        $x->str($fila, 2, 'Tipo de capacidad', 1);
        foreach ($tareas as $ti => $t) {
            $x->str($fila, $ti + 3, $t['categoria'] ?: '', 2);
        }
        $x->str($fila, $colCP,   'CP',    2);
        $x->str($fila, $colCI,   'CI',    2);
        $x->str($fila, $colCD,   'CD',    2);
        $x->str($fila, $colTot,  'Total', 2);
        $x->str($fila, $colNota, 'Nota',  2);
        $x->str($fila, $colR,    'R',     2);
        $x->str($fila, $colI,    'I',     2);

        $x->download($filename);
    }

    // ── Importación desde Teams ──────────────────────────────────────────

    public function importar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar('request');
        if (!$this->puedeAccederCurso($mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion = $this->obtenerAsignacionOFallar($mcId);

        $etapas      = (new Etapa())->asegurarEtapas($mcId);
        $etapa1      = $etapas[0] ?? null;
        $etapa2      = $etapas[1] ?? null;
        $etapaNombre = ($tab === 'etapa1') ? ($etapa1['nombre'] ?? '1ra Etapa') : ($etapa2['nombre'] ?? '2da Etapa');

        // GET → mostrar formulario de subida
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            require __DIR__ . '/../Vistas/asignaciones/importar.php';
            return;
        }

        // POST → parsear el archivo subido
        $archivo = $_FILES['archivo'] ?? null;
        if (!$archivo || $archivo['error'] !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Error al subir el archivo.');
            $this->redirigir("/asignaciones/importar?mc_id={$mcId}&etapa_id={$etapaId}&anio_id={$anioId}&tab={$tab}");
        }

        require_once __DIR__ . '/../lib/LectorXlsx.php';
        try {
            $lector = new LectorXlsx();
            $filas  = $lector->leer($archivo['tmp_name']);
        } catch (RuntimeException $e) {
            $this->flash('error', 'No se pudo leer el archivo: ' . $e->getMessage());
            $this->redirigir("/asignaciones/importar?mc_id={$mcId}&etapa_id={$etapaId}&anio_id={$anioId}&tab={$tab}");
        }

        // ── Parsear formato largo de Teams ────────────────────────────
        // Col D(4)=nombreCompleto, E(5)=nombre, F(6)=apellidos,
        // H(8)=tarea, M(13)=puntos, N(14)=maxPuntos
        $tareasMap  = [];  // nombre_tarea => max_puntos
        $scoresMap  = [];  // [nombre_tarea][alumno_key] => puntos

        $alumnos    = (new Alumno())->listarPorCursoAdmin($asignacion['curso_id']);
        $alumnosNorm = [];
        foreach ($alumnos as $a) {
            $alumnosNorm[$this->normalizar($a['nombre_completo'])] = (int)$a['id'];
        }

        foreach ($filas as $numFila => $celdas) {
            if ($numFila <= 2) continue;  // saltar encabezados
            $tarea      = trim($celdas[8]  ?? '');
            $maxPtsStr  = trim($celdas[14] ?? '');
            $ptsStr     = trim($celdas[13] ?? '');
            $apellidos  = trim($celdas[6]  ?? '');
            $nombre     = trim($celdas[5]  ?? '');
            $fullName   = trim($celdas[4]  ?? '');

            if ($tarea === '') continue;

            // Construir clave del alumno = "Apellidos, Nombre"
            $alumnoKey = $apellidos !== '' ? ($apellidos . ', ' . $nombre) : $fullName;

            // Max puntos (tomar el mayor encontrado para esa tarea)
            $maxPts = is_numeric($maxPtsStr) ? (float)$maxPtsStr : 0;
            if (!isset($tareasMap[$tarea]) || $maxPts > $tareasMap[$tarea]) {
                $tareasMap[$tarea] = $maxPts;
            }

            // Puntos del alumno
            $pts = is_numeric($ptsStr) ? (float)$ptsStr : null;
            $scoresMap[$tarea][$alumnoKey] = $pts;
        }

        // Ordenar tareas: numérico por el número inicial del nombre (1, 2… 10, 11…)
        uksort($tareasMap, function(string $a, string $b): int {
            $na = preg_match('/^\s*(\d+)/', $a, $ma) ? (int)$ma[1] : PHP_INT_MAX;
            $nb = preg_match('/^\s*(\d+)/', $b, $mb) ? (int)$mb[1] : PHP_INT_MAX;
            return $na !== $nb ? ($na <=> $nb) : strcmp($a, $b);
        });

        $tareasList = [];
        foreach ($tareasMap as $nombre => $max) {
            $tareasList[] = ['nombre' => $nombre, 'max' => (int) round((float)$max), 'tipo' => 'CP'];
        }

        // Pasar datos a la vista de configuración
        $parsedData = json_encode([
            'tareas'  => $tareasList,
            'scores'  => $scoresMap,
        ]);

        require __DIR__ . '/../Vistas/asignaciones/importar.php';
    }

    public function importarConfirmar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar();
        if (!$this->puedeAccederCurso($mcId) || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion = $this->obtenerAsignacionOFallar($mcId);

        $raw = json_decode($_POST['datos'] ?? '{}', true);
        if (!$raw || empty($raw['tareas'])) {
            $this->flash('error', 'No hay datos para importar.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $incluir = $_POST['incluir'] ?? [];
        $tipos   = $_POST['tipo']    ?? [];

        if (empty($incluir)) {
            $this->flash('error', 'No seleccionaste ninguna tarea.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $modeloTarea = new Tarea();
        $modeloCal   = new Calificacion();

        // Cargar alumnos y normalizar nombres para matching
        $alumnos = (new Alumno())->listarPorCursoAdmin($asignacion['curso_id']);
        $alumnosNorm = [];
        foreach ($alumnos as $a) {
            $alumnosNorm[$this->normalizar($a['nombre_completo'])] = (int)$a['id'];
        }

        $tareasCreadas = 0;
        $puntosGuardados = 0;

        $db = Database::conexion();
        $db->beginTransaction();
        try {
        foreach ($raw['tareas'] as $idx => $tareaData) {
            if (!in_array((string)$idx, $incluir, true)) continue;

            $categoriaForm = $tipos[$idx] ?? '';
            if (!in_array($categoriaForm, ['CP','CI','CD',''], true)) $categoriaForm = '';

            // Si ya existe una tarea con ese nombre en esta etapa, respetar todos sus datos
            // (nombre, puntaje_maximo, categoria pueden haber sido editados manualmente)
            $existente = $modeloTarea->buscarPorNombreYEtapa($etapaId, $tareaData['nombre']);
            if ($existente) {
                $tareaId = (int)$existente['id'];
                // No tocar nada: se preservan nombre, max, categoria tal como el profesor los dejó
            } else {
                $tareaId = $modeloTarea->crear([
                    'etapa_id'       => $etapaId,
                    'nombre'         => $tareaData['nombre'],
                    'categoria'      => $categoriaForm,
                    'puntaje_maximo' => (int) round((float)$tareaData['max']),
                    'origen'         => 'importado',
                ], 0);
                $tareasCreadas++;
            }

            // Importar puntos de cada alumno
            $scoresParaTarea = $raw['scores'][$tareaData['nombre']] ?? [];
            foreach ($scoresParaTarea as $alumnoKey => $pts) {
                if ($pts === null) continue;

                // Buscar match del alumno (exacto primero, luego normalizado)
                $alumnoId = $this->matchAlumno($alumnoKey, $alumnosNorm);
                if (!$alumnoId) continue;

                $modeloCal->guardarPuntos($tareaId, $alumnoId, (int) round((float)$pts));
                $puntosGuardados++;
            }
        }

        // Recalcular resultado_etapa para todos los alumnos
        $this->recalcularResultadosEtapa($etapaId, $asignacion['curso_id']);
        $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('error', 'La importación falló y no se guardó ningún dato. Reintentá.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $this->flash('exito', "Importación completada: {$tareasCreadas} tareas y {$puntosGuardados} calificaciones guardadas.");
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    // ── EduMeg ──────────────────────────────────────────────────────────────

    /** Paso 1 y 2: elegir el curso de EduMeg y los indicadores que pasan a ser tareas de la etapa. */
    public function edumeg(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar('request');
        if (!$this->puedeAccederCurso($mcId) || $etapaId <= 0 || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion  = $this->obtenerAsignacionOFallar($mcId);
        $etapaNombre = ($tab === 'etapa1') ? '1ra Etapa' : '2da Etapa';
        foreach ((new Etapa())->asegurarEtapas($mcId) as $e) {
            if ((int)$e['id'] === $etapaId) $etapaNombre = $e['nombre'];
        }

        $cliente     = ClienteEduMeg::desdeConfiguracion();
        $puedeConfig = $this->tienePermiso('gestionar_roles');
        $cursoEduMeg = (int)($_GET['curso'] ?? 0);
        $cursos = []; $datos = null; $errorEduMeg = null;
        if ($cliente) {
            try {
                $cursos = $cliente->cursos();
                if ($cursoEduMeg > 0) $datos = $cliente->notas($cursoEduMeg);
            } catch (RuntimeException $e) {
                $errorEduMeg = $e->getMessage();
            }
        }

        $vinculados = [];
        foreach ((new Tarea())->listarPorEtapa($etapaId, 0) as $t) {
            if (ClienteEduMeg::leerIdExterno($t['tarea_externa_id'] ?? null)) $vinculados[$t['tarea_externa_id']] = $t['nombre'];
        }
        $sinCoincidir = [];
        if ($datos) {
            $correos = array_flip(array_column($datos['students'], 'email'));
            foreach ((new Alumno())->listarCompletoPorCurso($asignacion['curso_id']) as $a) {
                $correo = strtolower(trim((string)($a['email'] ?? '')));
                if ($correo === '' || !isset($correos[$correo])) $sinCoincidir[] = $a['nombre_completo'];
            }
        }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/asignaciones/edumeg.php';
    }

    /** Crea una tarea por indicador elegido y trae las notas en el momento. */
    public function edumegVincular(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar();
        if (!$this->puedeAccederCurso($mcId) || $etapaId <= 0 || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion  = $this->obtenerAsignacionOFallar($mcId);
        $cursoEduMeg = (int)($_POST['curso'] ?? 0);
        $incluir     = array_map('strval', (array)($_POST['incluir'] ?? []));
        $tipos       = (array)($_POST['tipo'] ?? []);
        $volver      = "/asignaciones/edumeg?mc_id={$mcId}&etapa_id={$etapaId}&anio_id={$anioId}&tab={$tab}&curso={$cursoEduMeg}";
        $cliente     = ClienteEduMeg::desdeConfiguracion();
        if (!$cliente || $cursoEduMeg <= 0 || !$incluir) {
            $this->flash('error', 'Elegí al menos un indicador de EduMeg.');
            $this->redirigir($volver);
        }
        try {
            $datos = $cliente->notas($cursoEduMeg);   // nombres y máximos desde EduMeg, no desde el formulario
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir($volver);
        }

        $modeloTarea = new Tarea();
        $existentes  = array_column($modeloTarea->listarPorEtapa($etapaId, 0), 'tarea_externa_id');
        $creadas = 0; $maximosNoCompatibles = [];
        foreach ($datos['indicators'] as $ind) {
            if (!in_array((string)$ind['id'], $incluir, true)) continue;
            $idExterno = ClienteEduMeg::idExterno($cursoEduMeg, (string)$ind['id']);
            if (in_array($idExterno, $existentes, true)) continue;
            $maximo = ClienteEduMeg::puntajeEntero($ind['maximum'] ?? null);
            if ($maximo === null) { $maximosNoCompatibles[] = (string)$ind['name']; continue; }
            $categoria = $tipos[(string)$ind['id']] ?? 'CP';
            if (!in_array($categoria, ['CP', 'CI', 'CD', ''], true)) $categoria = 'CP';
            $modeloTarea->crear([
                'etapa_id'         => $etapaId,
                'nombre'           => mb_substr((string)$ind['name'], 0, 255),
                'categoria'        => $categoria,
                'puntaje_maximo'   => $maximo,
                'origen'           => 'importado',
                'tarea_externa_id' => $idExterno,
            ], 0);
            $creadas++;
        }
        $aviso = $this->sincronizarEduMeg($etapaId, (int)$asignacion['curso_id'], true);
        $mensajes = ["Se vincularon {$creadas} tareas con EduMeg."];
        if ($maximosNoCompatibles) $mensajes[] = 'GAPI admite solo puntos enteros; no se vincularon los máximos decimales: ' . implode(', ', $maximosNoCompatibles) . '.';
        if ($aviso) $mensajes[] = $aviso;
        $this->flash($aviso || $maximosNoCompatibles ? 'error' : 'exito', implode(' ', $mensajes));
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    /** Actualiza en el momento las notas de EduMeg de una etapa. */
    public function edumegActualizar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar();
        if (!$this->puedeAccederCurso($mcId) || $etapaId <= 0 || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion = $this->obtenerAsignacionOFallar($mcId);
        $aviso = $this->sincronizarEduMeg($etapaId, (int)$asignacion['curso_id'], true);
        $this->flash($aviso ? 'error' : 'exito', $aviso ?? 'Notas de EduMeg actualizadas.');
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    /**
     * Copia a GAPI los puntos de EduMeg de las tareas vinculadas de una etapa (alumnos por correo).
     * Sin corrección en EduMeg la celda queda vacía. Como mucho una vez por minuto, salvo $forzar.
     * Devuelve un aviso para mostrar si algo no se pudo actualizar.
     */
    private function sincronizarEduMeg(int $etapaId, int $cursoId, bool $forzar = false): ?string
    {
        $modeloTarea = new Tarea();
        $vinculadas  = [];
        foreach ($modeloTarea->listarPorEtapa($etapaId, 0) as $t) {
            $ref = ClienteEduMeg::leerIdExterno($t['tarea_externa_id'] ?? null);
            if ($ref) $vinculadas[] = $t + ['ref' => $ref];
        }
        if (!$vinculadas) return null;
        if (!$forzar && ($_SESSION['edumeg_sync'][$etapaId] ?? 0) > time() - 60) return $_SESSION['edumeg_sync_warning'][$etapaId] ?? null;

        $cliente = ClienteEduMeg::desdeConfiguracion();
        if (!$cliente) return 'Falta la dirección o la clave de EduMeg en Datos del sistema; las notas vinculadas no se actualizaron.';
        $notas = [];
        try {
            foreach (array_unique(array_column(array_column($vinculadas, 'ref'), 'curso')) as $c) {
                $notas[$c] = $cliente->notas((int)$c);
            }
        } catch (RuntimeException $e) {
            return $e->getMessage() . ' Se muestran las últimas notas guardadas.';
        }

        $modeloCal = new Calificacion();
        $grid      = $modeloCal->listarGridPorEtapa($etapaId);
        $alumnos   = (new Alumno())->listarCompletoPorCurso($cursoId);
        $faltantes = []; $noCompatibles = []; $sinCoincidir = []; $sinIndicador = []; $correoRepetido = [];
        $cambios   = 0;
        $db = Database::conexion();
        $db->beginTransaction();
        try {
            foreach ($vinculadas as $t) {
                $datos     = $notas[$t['ref']['curso']];
                $indicador = null;
                foreach ($datos['indicators'] as $ind) {
                    if ((string)$ind['id'] === $t['ref']['indicador']) { $indicador = $ind; break; }
                }
                if (!$indicador) { $faltantes[] = $t['nombre']; continue; }
                $tareaId = (int)$t['id'];
                $max = ClienteEduMeg::puntajeEntero($indicador['maximum'] ?? null);
                if ($max === null) { $noCompatibles[] = $t['nombre'] . ' (máximo)'; continue; }
                // Puntos extra de EduMeg (p. ej. OMAPA): máximo 0, suman al total sin agrandar la escala.
                $plan = ClienteEduMeg::prepararPuntajes((array)($datos['students'] ?? []), $alumnos, (string)$indicador['id'], ClienteEduMeg::esExtra($indicador) ? null : $max);
                foreach ($plan['incompatibles'] as $nombre) $noCompatibles[] = $t['nombre'] . ' / ' . $nombre;
                foreach ($plan['sinCoincidir'] as $id => $nombre) $sinCoincidir[$id] = $nombre;
                foreach ($plan['sinIndicador'] as $nombre) $sinIndicador[] = $t['nombre'] . ' / ' . $nombre;
                foreach ($plan['correoRepetido'] as $id => $nombre) $correoRepetido[$id] = $nombre;
                // Si cambió el máximo, no mezclar la nueva escala con notas antiguas que no pudimos actualizar.
                if ($max !== (int)$t['puntaje_maximo'] && ($plan['incompatibles'] || $plan['sinCoincidir'] || $plan['sinIndicador'] || $plan['correoRepetido'])) {
                    $noCompatibles[] = $t['nombre'] . ' (cambio de máximo pendiente)';
                    continue;
                }
                if ($max !== (int)$t['puntaje_maximo']) { $modeloTarea->actualizarMax($tareaId, $max); $cambios++; }
                foreach ($plan['actualizaciones'] as $alumnoId => $pts) {
                    $actual   = $grid[$alumnoId][$tareaId] ?? null;
                    if ($pts === null) {
                        if ($actual !== null) { $modeloCal->borrarPunto($tareaId, $alumnoId); $cambios++; }
                    } elseif ($actual !== $pts) {
                        $modeloCal->guardarPuntos($tareaId, $alumnoId, $pts);
                        $cambios++;
                    }
                }
            }
            if ($cambios > 0) $this->recalcularResultadosEtapa($etapaId, $cursoId);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('EduMeg: ' . $e->getMessage());
            return 'No se pudieron guardar las notas de EduMeg. Se muestran las últimas guardadas.';
        }
        $_SESSION['edumeg_sync'][$etapaId] = time();
        $lista = static function (array $items): string {
            $items = array_values(array_unique($items));$n = count($items);
            return implode(', ', array_slice($items, 0, 5)) . ($n > 5 ? ' y ' . ($n - 5) . ' más' : '');
        };
        $avisos = [];
        if ($faltantes) $avisos[] = 'Estos indicadores no están disponibles en EduMeg; se conservaron las notas anteriores: ' . $lista($faltantes) . '.';
        if ($noCompatibles) $avisos[] = 'GAPI admite solo puntos enteros entre cero y el máximo. No se redondearon ni actualizaron estos valores: ' . $lista($noCompatibles) . '.';
        if ($sinCoincidir) $avisos[] = 'No se encontró un correo coincidente en EduMeg para: ' . $lista($sinCoincidir) . '.';
        if ($correoRepetido) $avisos[] = 'Hay correos repetidos; no se actualizaron notas para: ' . $lista($correoRepetido) . '.';
        if ($sinIndicador) $avisos[] = 'Faltó el dato de estos indicadores en EduMeg; se conservaron las notas anteriores: ' . $lista($sinIndicador) . '.';
        $mensaje = $avisos ? implode(' ', $avisos) : null;
        $_SESSION['edumeg_sync_warning'][$etapaId] = $mensaje;
        return $mensaje;
    }

    // ── Empresario y JuegoOffice ────────────────────────────────────────────

    /** Elegir el curso y las actividades de la aplicación que pasan a ser tareas de la etapa. */
    public function aplicacion(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar('request');
        $app = (string)($_GET['app'] ?? '');
        if (!isset(ClienteAplicacion::APLICACIONES[$app]) || !$this->puedeAccederCurso($mcId) || $etapaId <= 0 || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $appNombre   = ClienteAplicacion::APLICACIONES[$app];
        $asignacion  = $this->obtenerAsignacionOFallar($mcId);
        $etapaNombre = ($tab === 'etapa1') ? '1ra Etapa' : '2da Etapa';
        foreach ((new Etapa())->asegurarEtapas($mcId) as $e) {
            if ((int)$e['id'] === $etapaId) $etapaNombre = $e['nombre'];
        }

        $cliente     = ClienteAplicacion::desdeConfiguracion($app);
        $puedeConfig = $this->tienePermiso('gestionar_roles');
        $cursoApp    = (int)($_GET['curso'] ?? 0);
        $cursos = []; $datos = null; $errorApp = null;
        if ($cliente) {
            try {
                $cursos = $cliente->cursos();
                if ($cursoApp > 0) $datos = $cliente->notas($cursoApp);
            } catch (RuntimeException $e) {
                $errorApp = $e->getMessage();
            }
        }

        $importadas = array_flip(array_filter(array_column((new Tarea())->listarPorEtapa($etapaId, 0), 'tarea_externa_id')));
        $sinCoincidir = [];
        if ($datos) {
            $correos = array_flip(array_map(fn($e) => strtolower(trim((string)($e['email'] ?? ''))), $datos['students']));
            foreach ((new Alumno())->listarCompletoPorCurso($asignacion['curso_id']) as $a) {
                $correo = strtolower(trim((string)($a['email'] ?? '')));
                if ($correo === '' || !isset($correos[$correo])) $sinCoincidir[] = $a['nombre_completo'];
            }
        }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/asignaciones/aplicacion.php';
    }

    /** Crea una tarea por actividad elegida y trae los puntajes en el momento. */
    public function aplicacionImportar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar();
        $app = (string)($_POST['app'] ?? '');
        if (!isset(ClienteAplicacion::APLICACIONES[$app]) || !$this->puedeAccederCurso($mcId) || $etapaId <= 0 || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion = $this->obtenerAsignacionOFallar($mcId);
        $cursoApp   = (int)($_POST['curso'] ?? 0);
        $incluir    = array_map('strval', (array)($_POST['incluir'] ?? []));
        $tipos      = (array)($_POST['tipo'] ?? []);
        $maximos    = (array)($_POST['maximo'] ?? []);
        $volver     = '/asignaciones/aplicacion?' . http_build_query(['app' => $app, 'mc_id' => $mcId, 'etapa_id' => $etapaId, 'anio_id' => $anioId, 'tab' => $tab, 'curso' => $cursoApp]);
        $cliente    = ClienteAplicacion::desdeConfiguracion($app);
        if (!$cliente || $cursoApp <= 0 || !$incluir) {
            $this->flash('error', 'Elegí al menos una actividad.');
            $this->redirigir($volver);
        }
        try {
            $datos = $cliente->notas($cursoApp);
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir($volver);
        }

        $nuevas = [];
        foreach ($datos['indicators'] as $ind) {
            $idInd = (string)$ind['id'];
            if (!in_array($idInd, $incluir, true)) continue;
            $maximo = filter_var($maximos[$idInd] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999]]);
            if ($maximo === false) {
                $this->flash('error', 'Escribí los puntos máximos (de 1 a 999) de cada actividad elegida.');
                $this->redirigir($volver);
            }
            $categoria = (string)($tipos[$idInd] ?? 'CP');
            $nuevas[] = [
                'etapa_id'         => $etapaId,
                'nombre'           => mb_substr((string)$ind['name'], 0, 255),
                'categoria'        => in_array($categoria, ['CP', 'CI', 'CD', ''], true) ? $categoria : 'CP',
                'puntaje_maximo'   => $maximo,
                'origen'           => 'importado',
                'tarea_externa_id' => ClienteAplicacion::idExterno($app, $cursoApp, $idInd),
            ];
        }

        $modeloTarea = new Tarea();
        $existentes  = array_column($modeloTarea->listarPorEtapa($etapaId, 0), 'tarea_externa_id');
        $creadas     = [];
        foreach ($nuevas as $nueva) {
            if (in_array($nueva['tarea_externa_id'], $existentes, true)) continue;
            $modeloTarea->crear($nueva, 0);
            $creadas[] = $nueva['tarea_externa_id'];
        }
        if (!$creadas) {
            $this->flash('error', 'Esas actividades ya estaban importadas en esta etapa.');
            $this->redirigir($volver);
        }
        [$traidos, $aviso, $fallo] = $this->importarAplicaciones($etapaId, (int)$asignacion['curso_id'], $creadas);
        $this->flash($fallo ? 'error' : 'exito', trim('Tareas creadas: ' . count($creadas) . ". Puntajes importados: {$traidos}. " . $aviso));
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    /** Vuelve a traer los puntajes de todas las tareas de Empresario y JuegoOffice de la etapa. */
    public function aplicacionActualizar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar();
        if (!$this->puedeAccederCurso($mcId) || $etapaId <= 0 || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion = $this->obtenerAsignacionOFallar($mcId);
        [$traidos, $aviso, $fallo] = $this->importarAplicaciones($etapaId, (int)$asignacion['curso_id']);
        $this->flash($fallo ? 'error' : 'exito', trim("Puntajes importados: {$traidos}. " . $aviso));
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    /**
     * Copia los puntajes de las tareas de aplicaciones, llevados al máximo de cada tarea.
     * Quien todavía no hizo la actividad, o no coincide por correo, conserva lo que ya tenía.
     * @param list<string>|null $soloIds tarea_externa_id a importar (null = todas las de la etapa)
     * @return array{0:int,1:string,2:bool} puntajes traídos, aviso (vacío si no hay) y si algo no se pudo traer
     */
    private function importarAplicaciones(int $etapaId, int $cursoId, ?array $soloIds = null): array
    {
        $porCurso = [];
        foreach ((new Tarea())->listarPorEtapa($etapaId, 0) as $t) {
            $ref = ClienteAplicacion::leerIdExterno($t['tarea_externa_id'] ?? null);
            if ($ref && ($soloIds === null || in_array($t['tarea_externa_id'], $soloIds, true))) {
                $porCurso[$ref['app'] . ':' . $ref['curso']][] = $t + ['ref' => $ref];
            }
        }
        $modeloCal = new Calificacion();
        $alumnos   = (new Alumno())->listarCompletoPorCurso($cursoId);
        $traidos   = 0; $cambios = 0; $avisos = []; $faltantes = []; $sinCoincidir = []; $correoRepetido = [];
        $grid      = $modeloCal->listarGridPorEtapa($etapaId);
        $pendientes = [];
        foreach ($porCurso as $tareas) {
            ['app' => $app, 'curso' => $curso] = $tareas[0]['ref'];
            $nombreApp = ClienteAplicacion::APLICACIONES[$app];
            $cliente   = ClienteAplicacion::desdeConfiguracion($app);
            if (!$cliente) { $avisos[] = "Falta la dirección o la clave de {$nombreApp} en Datos del sistema."; continue; }
            try {
                $datos = $cliente->notas($curso);
            } catch (RuntimeException $e) {
                $avisos[] = $e->getMessage() . ' Se conservaron los puntajes anteriores.';
                continue;
            }
            $indicadores = array_column($datos['indicators'], null, 'id');
            foreach ($tareas as $t) {
                $idInd = $t['ref']['indicador'];
                if (!isset($indicadores[$idInd])) { $faltantes[] = $t['nombre']; continue; }
                $max  = (int)$t['puntaje_maximo'];
                $plan = ClienteEduMeg::prepararPuntajes(
                    ClienteAplicacion::escalarEstudiantes($datos['students'], $idInd, $indicadores[$idInd]['maximum'] ?? 0, $max),
                    $alumnos, $idInd, $max
                );
                foreach ($plan['sinCoincidir'] as $nombre) $sinCoincidir[] = $nombre . " ({$nombreApp})";
                foreach ($plan['correoRepetido'] as $nombre) $correoRepetido[] = $nombre . " ({$nombreApp})";
                foreach ($plan['actualizaciones'] as $alumnoId => $pts) {
                    if ($pts !== null) $pendientes[] = [(int)$t['id'], $alumnoId, $pts];
                }
            }
        }

        $db = Database::conexion();
        $db->beginTransaction();
        try {
            foreach ($pendientes as [$tareaId, $alumnoId, $pts]) {
                $traidos++;
                if (($grid[$alumnoId][$tareaId] ?? null) === $pts) continue;
                $modeloCal->guardarPuntos($tareaId, $alumnoId, $pts);
                $cambios++;
            }
            // Una tarea nueva cambia el máximo de la etapa aunque todavía no traiga puntajes
            if ($cambios > 0 || $soloIds) $this->recalcularResultadosEtapa($etapaId, $cursoId);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Aplicaciones: ' . $e->getMessage());
            return [0, 'No se pudieron guardar los puntajes. Quedaron los anteriores.', true];
        }
        $lista = static function (array $items): string {
            $items = array_values(array_unique($items)); $n = count($items);
            return implode(', ', array_slice($items, 0, 5)) . ($n > 5 ? ' y ' . ($n - 5) . ' más' : '');
        };
        $fallo = $avisos || $faltantes;
        if ($faltantes) $avisos[] = 'Estas actividades ya no están en la aplicación; se conservaron los puntajes: ' . $lista($faltantes) . '.';
        if ($sinCoincidir) $avisos[] = 'No se encontró el correo de: ' . $lista($sinCoincidir) . '.';
        if ($correoRepetido) $avisos[] = 'Hay correos repetidos; no se importó a: ' . $lista($correoRepetido) . '.';
        return [$traidos, implode(' ', $avisos), $fallo];
    }

    // ── Importación desde Planilla Proceso ──────────────────────────────────

    public function importarPlanilla(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar('request');
        if (!$this->puedeAccederCurso($mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $asignacion = $this->obtenerAsignacionOFallar($mcId);

        $etapas      = (new Etapa())->asegurarEtapas($mcId);
        $etapaNombre = ($tab === 'etapa2') ? ($etapas[1]['nombre'] ?? '2da Etapa') : ($etapas[0]['nombre'] ?? '1ra Etapa');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            require __DIR__ . '/../Vistas/asignaciones/importar_planilla.php';
            return;
        }

        $errorParseo = null;  // si se pone, muestra error en la vista (paso 1)
        require_once __DIR__ . '/../lib/LectorXlsx.php';

        // ── Obtener el archivo xlsx (subida nueva o temp guardado) ───────────
        $archivo    = $_FILES['archivo'] ?? null;
        $hojaPath   = $_POST['hoja_path'] ?? '';   // viene del selector de hojas
        $tmpKey     = 'planilla_tmp_' . $mcId;     // clave de sesión por asignación
        $tmpPath    = null;

        if ($archivo && $archivo['error'] === UPLOAD_ERR_OK) {
            // Subida nueva: guardar en /tmp para poder reusar si hay selector de hojas
            $dest = sys_get_temp_dir() . '/gapi_' . session_id() . '_' . $mcId . '.xlsx';
            if (move_uploaded_file($archivo['tmp_name'], $dest)) {
                $tmpPath = $dest;
                $_SESSION[$tmpKey] = $dest;
            } else {
                $errorParseo = 'No se pudo guardar el archivo en el servidor.';
            }
        } elseif ($hojaPath && !empty($_SESSION[$tmpKey]) && file_exists($_SESSION[$tmpKey])) {
            // Selector de hojas: reusar el archivo guardado
            $tmpPath = $_SESSION[$tmpKey];
        } else {
            $uploadErrors = [
                UPLOAD_ERR_INI_SIZE  => 'El archivo supera el límite del servidor (upload_max_filesize).',
                UPLOAD_ERR_FORM_SIZE => 'El archivo supera el límite del formulario.',
                UPLOAD_ERR_PARTIAL   => 'El archivo se subió parcialmente.',
                UPLOAD_ERR_NO_FILE   => 'No se seleccionó ningún archivo.',
                UPLOAD_ERR_NO_TMP_DIR=> 'Falta carpeta temporal en el servidor.',
                UPLOAD_ERR_CANT_WRITE=> 'Error al escribir en el servidor.',
            ];
            $cod = $archivo['error'] ?? -1;
            $errorParseo = $uploadErrors[$cod] ?? "Seleccioná un archivo para continuar (código {$cod}).";
        }

        // ── Listar hojas y pedir selección si hay más de una ─────────────────
        $selectHojas = null;   // si se pone, muestra el selector de hojas
        $filas = [];
        if (!$errorParseo) {
            $lector = new LectorXlsx();
            try {
                $hojas = $lector->listarHojas($tmpPath);
            } catch (RuntimeException $e) {
                $hojas = [];
                $errorParseo = 'No se pudo leer el archivo xlsx: ' . $e->getMessage();
            }

            if (!$errorParseo) {
                if (count($hojas) > 1 && $hojaPath === '') {
                    // Mostrar selector de hojas (paso 1.5) sin borrar el temp
                    $selectHojas = $hojas;
                    require __DIR__ . '/../Vistas/asignaciones/importar_planilla.php';
                    return;
                }

                // Validar la hoja seleccionada
                $validPaths = array_column($hojas, 'path');
                if ($hojaPath && !in_array($hojaPath, $validPaths, true)) {
                    $errorParseo = 'La hoja seleccionada no es válida.';
                } else {
                    $hojaUsada = $hojaPath ?: ($hojas[0]['path'] ?? '');
                    try {
                        $filas = $lector->leer($tmpPath, $hojaUsada);
                        // Ya no necesitamos el temp
                        @unlink($tmpPath);
                        unset($_SESSION[$tmpKey]);
                    } catch (RuntimeException $e) {
                        $errorParseo = 'Error al leer la hoja: ' . $e->getMessage();
                    }
                }
            }
        }

        // ── Detectar fila de encabezado ──────────────────────────────────────
        $headerRow = null;
        if (!$errorParseo) {
            foreach ($filas as $numFila => $celdas) {
                foreach ($celdas as $colNum => $val) {
                    $v = mb_strtolower(trim((string)$val));
                    if (str_contains($v, 'apellido') || str_contains($v, 'nombre completo')) {
                        $headerRow = $numFila;
                        break 2;
                    }
                }
            }
            if (!$headerRow) {
                // Debug: mostrar las primeras celdas para ayudar a diagnosticar
                $preview = [];
                foreach (array_slice($filas, 0, 12, true) as $r => $cols) {
                    $vals = [];
                    foreach (array_slice($cols, 0, 4, true) as $c => $v) {
                        $vals[] = "[$c]=" . mb_substr((string)$v, 0, 20);
                    }
                    $preview[] = "Fila $r: " . implode(', ', $vals);
                }
                $errorParseo = 'No se encontró fila de encabezado (busco "Apellido" o "Nombre completo" en cualquier celda de las primeras 12 filas). '
                    . 'Contenido detectado: ' . implode(' | ', $preview);
            }
        }

        $maxRow   = $headerRow ? $headerRow + 1 : 0;
        $taskCols = [];
        $sumCols  = ['CP' => null, 'CI' => null, 'CD' => null, 'TOTAL' => null];
        $condCols = ['R' => null, 'I' => null];  // Responsabilidad, Integración

        // ── Detectar columnas de tareas y columnas resumen ───────────────────
        if (!$errorParseo) {
            // Detectar columna del nombre (la que tiene "Apellido")
            $nombreCol = null;
            foreach ($filas[$headerRow] as $colNum => $val) {
                if (str_contains(mb_strtolower((string)$val), 'apellido')) {
                    $nombreCol = $colNum;
                    break;
                }
            }
            $nombreCol = $nombreCol ?? 2;  // por defecto col B

            $inSummary = false;  // true desde que aparece CP/CI/CD/Total
            foreach ($filas[$headerRow] as $colNum => $header) {
                if ($colNum <= $nombreCol) continue;
                $header = trim((string)$header);
                if ($header === '') continue;
                // Primera "palabra" sin espacios/paréntesis, en mayúsculas
                $pp = strtoupper(preg_replace('/[\s:(].*/u', '', $header));

                // Columnas resumen numéricas (CP/CI/CD/Total)
                if (in_array($pp, ['CP', 'CI', 'CD', 'TOTAL'])) {
                    $sumCols[$pp] = $colNum;
                    $inSummary = true;
                    continue;
                }
                // Responsabilidad: "Responsabilidad", "Resp", "R" — usar solo la primera ocurrencia
                if ($inSummary && $condCols['R'] === null && ($pp === 'R' || preg_match('/^RESP/i', $pp))) {
                    $condCols['R'] = $colNum; continue;
                }
                // Integración: "Integración", "Int", "I" — usar solo la primera ocurrencia
                if ($inSummary && $condCols['I'] === null && ($pp === 'I' || preg_match('/^INT/i', $pp))) {
                    $condCols['I'] = $colNum; continue;
                }
                // Nota/Promedio/Final: sigue escaneando (no break) para poder encontrar R/I después
                if (preg_match('/^(nota|promedio|final|calif)/i', $header)) {
                    $inSummary = true;  // tratar lo que viene después como sección resumen
                    continue;
                }
                // Si ya estamos en la sección de resumen, ignorar columnas desconocidas
                if ($inSummary) continue;
                // Columna de tarea
                $maxPts = trim((string)($filas[$maxRow][$colNum] ?? ''));
                $taskCols[$colNum] = [
                    'nombre'  => $header,
                    'max'     => is_numeric($maxPts) ? (float)$maxPts : 0,
                    'tipo'    => '',
                    'col'     => $colNum,
                    'gapi_id' => null,
                ];
            }
            if (empty($taskCols)) {
                $errorParseo = 'No se detectaron columnas de tareas (buscamos desde la columna siguiente al nombre hacia la derecha, hasta "CP", "Total" o "Nota"). '
                    . 'Fila de encabezado detectada: fila ' . $headerRow . '.';
            } else {
                // Detectar si es un reporte de Teams (tiene columnas típicas como "Tareas", "Puntos", "Estado")
                $teamsKeywords = ['tareas', 'puntos', 'estado', 'etiqueta', 'porcentaje'];
                $taskColNames  = array_map(fn($tc) => mb_strtolower(trim($tc['nombre'])), $taskCols);
                $teamsHits     = count(array_intersect($taskColNames, $teamsKeywords));
                if ($teamsHits >= 2) {
                    $errorParseo = 'Este archivo parece ser un reporte de Teams (contiene columnas "Tareas", "Puntos", "Estado", etc.). '
                        . 'Para importar desde Teams usá el botón "Importar desde Teams" (ícono de flecha hacia abajo).';
                }
            }
        }

        // Si hubo error de parseo, volver al paso 1 con el mensaje
        if ($errorParseo) {
            $errorParseoMsj = $errorParseo;
            require __DIR__ . '/../Vistas/asignaciones/importar_planilla.php';
            return;
        }

        // ── Detectar fila de tipos (CP/CI/CD en las columnas de tareas) ──────
        $taskColsCount = count($taskCols);
        foreach ($filas as $numFila => $celdas) {
            if ($numFila <= $maxRow) continue;
            $b = trim((string)($celdas[$nombreCol] ?? ''));
            if ($b !== '' && !preg_match('/^(tipo|cp|ci|cd)$/i', $b)) continue;
            $tipoCnt = 0;
            foreach ($taskCols as $colNum => $tc) {
                $v = strtoupper(trim($celdas[$colNum] ?? ''));
                if (in_array($v, ['CP', 'CI', 'CD'])) $tipoCnt++;
            }
            if ($tipoCnt >= max(1, (int)($taskColsCount / 3))) {
                foreach ($taskCols as $colNum => &$tc) {
                    $v = strtoupper(trim($celdas[$colNum] ?? ''));
                    if (in_array($v, ['CP', 'CI', 'CD'])) $tc['tipo'] = $v;
                }
                unset($tc);
                break;
            }
        }

        // ── Filas de alumnos ─────────────────────────────────────────────────
        $studentsExcel = [];
        foreach ($filas as $numFila => $celdas) {
            if ($numFila <= $maxRow) continue;
            $b = trim($celdas[$nombreCol] ?? '');
            if ($b === '' || is_numeric($b)) continue;
            // Descartar si parece fila de tipos
            $tipoCnt2 = 0;
            foreach ($taskCols as $colNum => $tc) {
                $v = strtoupper(trim($celdas[$colNum] ?? ''));
                if (in_array($v, ['CP', 'CI', 'CD'])) $tipoCnt2++;
            }
            if ($tipoCnt2 >= max(1, (int)($taskColsCount / 3))) continue;

            $scores = [];
            foreach ($taskCols as $colNum => $tc) {
                $v = trim($celdas[$colNum] ?? '');
                // Celda vacía → null (no presentó): se deja en blanco, NO se guarda 0.
                $scores[$colNum] = is_numeric($v) ? (int)round((float)$v) : null;
            }
            // Leer valores resumen directos del Excel (CP/CI/CD/Total si existen)
            $cpDir  = $sumCols['CP']    !== null ? (int)round((float)($celdas[$sumCols['CP']]    ?? 0)) : null;
            $ciDir  = $sumCols['CI']    !== null ? (int)round((float)($celdas[$sumCols['CI']]    ?? 0)) : null;
            $cdDir  = $sumCols['CD']    !== null ? (int)round((float)($celdas[$sumCols['CD']]    ?? 0)) : null;
            $totDir = $sumCols['TOTAL'] !== null ? (int)round((float)($celdas[$sumCols['TOTAL']] ?? 0)) : null;
            // Leer Responsabilidad e Integración (letras: I/A/B/MB/E)
            $condValid = ['I','A','B','MB','E'];
            $rDir = null; $iDir = null;
            if ($condCols['R'] !== null) {
                $rv = strtoupper(trim($celdas[$condCols['R']] ?? ''));
                if (in_array($rv, $condValid, true)) $rDir = $rv;
            }
            if ($condCols['I'] !== null) {
                $iv = strtoupper(trim($celdas[$condCols['I']] ?? ''));
                if (in_array($iv, $condValid, true)) $iDir = $iv;
            }
            $studentsExcel[] = [
                'nombre'       => $b,
                'scores'       => $scores,
                'cp_direct'    => $cpDir,
                'ci_direct'    => $ciDir,
                'cd_direct'    => $cdDir,
                'total_direct' => $totDir,
                'r_direct'     => $rDir,
                'i_direct'     => $iDir,
            ];
        }

        // ── Cargar tareas y alumnos de GAPI ──────────────────────────────────
        $tareasGapi = (new Tarea())->listarPorEtapa($etapaId, 0);
        $alumnos    = (new Alumno())->listarPorCursoAdmin($asignacion['curso_id']);

        $alumnosNorm = [];
        foreach ($alumnos as $a) {
            $alumnosNorm[$this->normalizar($a['nombre_completo'])] = $a;
        }
        $tareasNorm   = [];
        $tareasByNum  = [];
        foreach ($tareasGapi as $t) {
            $tareasNorm[$this->normalizar($t['nombre'])] = $t;
            $num = $this->extraerNumeroTarea($t['nombre']);
            if ($num !== null && !isset($tareasByNum[$num])) {
                $tareasByNum[$num] = $t;
            }
        }

        $resultadosList = (new ResultadoEtapa())->listarPorEtapa($etapaId, 0);
        $resultadosMap  = $this->indexarPorAlumno($resultadosList);

        // Match columnas Excel con tareas GAPI: primero por número, luego por nombre normalizado
        foreach ($taskCols as $colNum => &$tc) {
            $numExcel = $this->extraerNumeroTarea($tc['nombre']);
            $matched  = null;
            if ($numExcel !== null && isset($tareasByNum[$numExcel])) {
                $matched = $tareasByNum[$numExcel];
            } elseif (isset($tareasNorm[$this->normalizar($tc['nombre'])])) {
                $matched = $tareasNorm[$this->normalizar($tc['nombre'])];
            }
            if ($matched) {
                $tc['gapi_id']     = (int)$matched['id'];
                $tc['gapi_nombre'] = $matched['nombre'];
            }
        }
        unset($tc);

        // ── Datos por alumno ──────────────────────────────────────────────────
        $alumnosData = [];
        foreach ($studentsExcel as $se) {
            $norm       = $this->normalizar($se['nombre']);
            $gapiAlumno = $alumnosNorm[$norm] ?? null;
            if (!$gapiAlumno) {
                $gapiAlumno = $this->matchAlumnoObj($norm, $alumnosNorm);
            }
            $gapiId = $gapiAlumno ? (int)$gapiAlumno['id'] : null;

            // Totales calculados desde tareas individuales (por tipo)
            $cpEx = $ciEx = $cdEx = 0;
            foreach ($taskCols as $colNum => $tc) {
                $pts = $se['scores'][$colNum] ?? 0;
                if ($tc['tipo'] === 'CP')     $cpEx += $pts;
                elseif ($tc['tipo'] === 'CI') $ciEx += $pts;
                elseif ($tc['tipo'] === 'CD') $cdEx += $pts;
            }
            $totEx = $cpEx + $ciEx + $cdEx;

            // Usar valores directos del Excel si están disponibles (columnas resumen)
            $cpShow  = $se['cp_direct']    ?? $cpEx;
            $ciShow  = $se['ci_direct']    ?? $ciEx;
            $cdShow  = $se['cd_direct']    ?? $cdEx;
            $totShow = $se['total_direct'] ?? $totEx;

            $res    = $gapiId ? ($resultadosMap[$gapiId] ?? null) : null;
            $tieneG = $res && ((int)$res['puntaje_total'] > 0 || (int)$res['cp_obtenido'] > 0);

            $alumnosData[] = [
                'excel_nombre'    => $se['nombre'],
                'gapi_id'         => $gapiId,
                'gapi_nombre'     => $gapiAlumno ? $gapiAlumno['nombre_completo'] : null,
                'scores'          => $se['scores'],
                'cp_excel'        => $cpShow,
                'ci_excel'        => $ciShow,
                'cd_excel'        => $cdShow,
                'total_excel'     => $totShow,
                'cp_direct'       => $se['cp_direct'],
                'ci_direct'       => $se['ci_direct'],
                'cd_direct'       => $se['cd_direct'],
                'total_direct'    => $se['total_direct'],
                'r_direct'        => $se['r_direct'] ?? null,
                'i_direct'        => $se['i_direct'] ?? null,
                'r_gapi'          => $res ? ($res['responsabilidad'] ?: null) : null,
                'i_gapi'          => $res ? ($res['integracion']     ?: null) : null,
                'cp_gapi'         => $res ? (int)$res['cp_obtenido']   : null,
                'ci_gapi'         => $res ? (int)$res['ci_obtenido']   : null,
                'cd_gapi'         => $res ? (int)$res['cd_obtenido']   : null,
                'total_gapi'      => $res ? (int)$res['puntaje_total'] : null,
                'tiene_datos_gapi' => $tieneG,
                'tiene_conflicto'  => $tieneG && ($totShow !== (int)($res['puntaje_total'] ?? 0)),
            ];
        }

        if (empty($alumnosData)) {
            $errorParseoMsj = 'No se encontraron alumnos en la planilla. '
                . 'Si estás importando un reporte de Teams (calificaciones por alumno), usá el botón '
                . '"Importar desde Teams" (ícono de flecha hacia abajo).';
            require __DIR__ . '/../Vistas/asignaciones/importar_planilla.php';
            return;
        }

        $parsedData = json_encode([
            'tareas'       => array_values($taskCols),
            'alumnos'      => $alumnosData,
            'hasSumCols'   => count(array_filter($sumCols)) > 0,
            'hasCondCols'  => count(array_filter($condCols)) > 0,
        ]);

        require __DIR__ . '/../Vistas/asignaciones/importar_planilla.php';
    }

    public function importarPlanillaConfirmar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');
        ['mcId' => $mcId, 'etapaId' => $etapaId, 'anioId' => $anioId, 'tab' => $tab] = $this->paramsImportar();
        if (!$this->puedeAccederCurso($mcId) || !$this->etapaEnCurso($etapaId, $mcId)) {
            $this->flash('error', 'No tenés acceso a esa asignación.');
            $this->redirigir('/planilla?anio_id=' . $anioId);
        }
        $modo       = $_POST['modo'] ?? 'todo';
        $asignacion = $this->obtenerAsignacionOFallar($mcId);

        $raw = json_decode($_POST['datos'] ?? '{}', true);
        if (!$raw || empty($raw['alumnos'])) {
            $this->flash('error', 'No hay datos para importar.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $tareasList    = $raw['tareas'];
        $alumnosList   = $raw['alumnos'];
        $incluirIdx    = array_flip($_POST['incluir_alumno'] ?? []);

        $modeloTarea   = new Tarea();
        $modeloCal     = new Calificacion();

        $db = Database::conexion();
        $db->beginTransaction();
        try {

        // ── Fase 1: Tareas ────────────────────────────────────────────────────────
        // 'todo'    → si existe: actualiza nombre+tipo+máx; si no existe: la crea
        // 'valores' → solo actúa sobre las que ya matchearon (no crea nuevas)
        $tareaIdMap = [];  // posición en tareasList => gapi_id
        foreach ($tareasList as $idx => $tc) {
            $nombre = $tc['nombre'] ?? '';
            $tipo   = in_array($tc['tipo'] ?? '', ['CP','CI','CD'], true) ? $tc['tipo'] : '';
            $max    = (int)round((float)($tc['max'] ?? 0));

            if (!empty($tc['gapi_id'])) {
                $gapiTareaId = (int)$tc['gapi_id'];
                $tareaIdMap[$idx] = $gapiTareaId;
                if ($modo === 'todo' && $nombre !== '') {
                    $modeloTarea->actualizar($gapiTareaId, $nombre, null, $max, $tipo);
                }
            } elseif ($modo === 'todo' && $nombre !== '') {
                // No matcheó → crearla (solo en modo 'todo')
                $existente = $modeloTarea->buscarPorNombreYEtapa($etapaId, $nombre);
                if ($existente) {
                    $tareaIdMap[$idx] = (int)$existente['id'];
                    $modeloTarea->actualizar((int)$existente['id'], $nombre, null, $max, $tipo);
                } else {
                    $tareaIdMap[$idx] = $modeloTarea->crear([
                        'etapa_id'       => $etapaId,
                        'nombre'         => $nombre,
                        'categoria'      => $tipo,
                        'puntaje_maximo' => $max,
                        'origen'         => 'importado',
                    ], 0);
                }
            }
            // 'valores': si no hay gapi_id → ignorar
        }

        // ── Fase 2: Importar puntajes por alumno ─────────────────────────────
        $importados = $saltados = 0;
        foreach ($alumnosList as $idx => $alumno) {
            $gapiId = $alumno['gapi_id'];
            if (!$gapiId) { $saltados++; continue; }

            $incluir = match ($modo) {
                'todo'      => true,
                'valores'   => $alumno['total_excel'] > 0,
                'actuales'  => !$alumno['tiene_datos_gapi'],
                'individual' => isset($incluirIdx[(string)$idx]),
                default     => false,
            };

            if (!$incluir) { $saltados++; continue; }

            $guardados = 0;
            foreach ($tareasList as $tIdx => $tc) {
                $gapiTareaId = $tareaIdMap[$tIdx] ?? null;
                if (!$gapiTareaId) continue;
                $raw = $alumno['scores'][(string)($tc['col'] ?? 0)] ?? null;
                if ($raw === null || $raw === '') {
                    // Celda vacía en la planilla → no presentó: dejar en blanco (sin fila, no un 0).
                    $modeloCal->borrarPunto($gapiTareaId, $gapiId);
                } else {
                    $modeloCal->guardarPuntos($gapiTareaId, $gapiId, (int)$raw);
                }
                $guardados++;
            }
            if ($guardados > 0) $importados++; else $saltados++;
        }

        // Recalcular resultados para TODOS los alumnos del curso
        $this->recalcularResultadosEtapa($etapaId, $asignacion['curso_id']);

        // Si el Excel tenía columnas resumen (CP/CI/CD/Total), sobreescribir con esos valores directos
        // para los alumnos importados (son más fiables que el cálculo por tipo de tarea)
        if (!empty($raw['hasSumCols'])) {
            $tareasCreadas = (new Tarea())->listarPorEtapa($etapaId, 0);
            $maxTotal = array_sum(array_column(
                array_filter($tareasCreadas, fn($t) => !empty($t['categoria'])),
                'puntaje_maximo'
            ));
            $modeloResEtapa = new ResultadoEtapa();
            foreach ($alumnosList as $alumno) {
                $gapiId = $alumno['gapi_id'];
                if (!$gapiId) continue;
                if ($alumno['cp_direct'] === null) continue;
                $cp  = (int)($alumno['cp_direct']    ?? 0);
                $ci  = (int)($alumno['ci_direct']    ?? 0);
                $cd  = (int)($alumno['cd_direct']    ?? 0);
                $tot = (int)($alumno['total_direct'] ?? ($cp + $ci + $cd));
                $nota = $maxTotal > 0 ? \Escala::calcularNota($tot, $maxTotal) : 1;
                $modeloResEtapa->guardarGrades($gapiId, $etapaId, $cp, $ci, $cd, $tot, $nota);
            }
        }

        // Importar Responsabilidad e Integración si venían en el Excel
        if (!empty($raw['hasCondCols'])) {
            $modeloResEtapa2 = new ResultadoEtapa();
            $condValid = ['I', 'A', 'B', 'MB', 'E'];
            foreach ($alumnosList as $alumno) {
                $gapiId = $alumno['gapi_id'];
                if (!$gapiId) continue;
                $rVal = in_array($alumno['r_direct'] ?? '', $condValid, true) ? $alumno['r_direct'] : null;
                $iVal = in_array($alumno['i_direct'] ?? '', $condValid, true) ? $alumno['i_direct'] : null;
                if ($rVal !== null || $iVal !== null) {
                    $modeloResEtapa2->guardarCondicionantes($gapiId, $etapaId, $rVal, $iVal);
                }
            }
        }

        $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('error', 'La importación falló y no se guardó ningún dato. Reintentá.');
            $this->redirigir($this->urlVer($mcId, $tab, $anioId));
        }

        $this->flash('exito', "{$importados} alumno(s) importados desde la planilla.");
        $this->redirigir($this->urlVer($mcId, $tab, $anioId));
    }

    /** Normaliza nombre para comparación (minúsculas, sin tildes) */
    private function normalizar(string $s): string
    {
        $de = ['á','é','í','ó','ú','ü','ñ','Á','É','Í','Ó','Ú','Ü','Ñ','à','â','ê','î','ô','û'];
        $a  = ['a','e','i','o','u','u','n','a','e','i','o','u','u','n','a','a','e','i','o','u'];
        $s = mb_strtolower(str_replace($de, $a, trim($s)));
        // Tolerar comas repetidas o mal espaciadas (ej. Teams: "Balotta,, Ana" → "balotta, ana")
        $s = preg_replace('/\s*,[\s,]*/', ', ', $s);
        $s = trim($s, " ,");
        return preg_replace('/\s+/', ' ', $s);
    }

    /** Búsqueda fuzzy en un mapa [nombreNorm => valor]: exacta primero, luego por palabras clave */
    private function buscarEnMapa(string $normKey, array $mapa): mixed
    {
        if (isset($mapa[$normKey])) return $mapa[$normKey];
        $palabras = array_filter(
            array_map(fn($p) => trim($p, ',.;'), explode(' ', $normKey)),
            fn($p) => strlen($p) > 2
        );
        foreach ($mapa as $nk => $val) {
            $match = true;
            foreach ($palabras as $p) {
                if (!str_contains($nk, $p)) { $match = false; break; }
            }
            if ($match) return $val;
        }
        return null;
    }

    /** Busca ID de alumno a partir de nombre de Teams en mapa [normalizado => int] */
    private function matchAlumno(string $alumnoKey, array $alumnosNorm): ?int
    {
        return $this->buscarEnMapa($this->normalizar($alumnoKey), $alumnosNorm);
    }

    /** Devuelve ['etapa_id' => ..., 'curso_id' => ...] a partir del id de una tarea */
    private function cursoYEtapaDeTarea(int $tareaId): ?array
    {
        $stmt = Database::conexion()->prepare(
            'SELECT t.etapa_id, mc.curso_id
             FROM tareas t
             JOIN etapas e ON e.id = t.etapa_id
             JOIN materia_curso mc ON mc.id = e.materia_curso_id
             WHERE t.id = ?
             LIMIT 1'
        );
        $stmt->execute([$tareaId]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    /** Recalcula cp/ci/cd/total/nota en resultado_etapa para todos los alumnos de un curso */
    private function recalcularResultadosEtapa(int $etapaId, int $cursoId): void
    {
        $modeloTarea    = new Tarea();
        $modeloCal      = new Calificacion();
        $modeloAlumno   = new Alumno();
        $modeloResEtapa = new ResultadoEtapa();

        $tareas   = $modeloTarea->listarPorEtapa($etapaId, 0);
        $alumnos  = $modeloAlumno->listarPorCursoAdmin($cursoId);
        $maxTotal = $this->maxPorCategoria($tareas)['total'];
        $grid     = $modeloCal->listarGridPorEtapa($etapaId);

        foreach ($alumnos as $a) {
            $alumnoId = (int)$a['id'];
            $cp = $ci = $cd = 0;
            foreach ($tareas as $t) {
                if (!($t['cuenta_puntaje'] ?? 1)) continue;
                $pts = (int) round((float)($grid[$alumnoId][$t['id']] ?? 0));
                if ($t['categoria'] === 'CP')       $cp += $pts;
                elseif ($t['categoria'] === 'CI')   $ci += $pts;
                elseif ($t['categoria'] === 'CD')   $cd += $pts;
                // categoria vacía: tarea auxiliar, no suma
            }
            $total = $cp + $ci + $cd;
            $nota  = $maxTotal > 0 ? Escala::calcularNota($total, $maxTotal) : 1;

            // guardarGrades preserva R/I existentes (no los sobreescribe)
            $modeloResEtapa->guardarGrades($alumnoId, $etapaId, $cp, $ci, $cd, $total, $nota);
        }
    }

    private function indexarPorAlumno(array $filas): array
    {
        $idx = [];
        foreach ($filas as $f) $idx[(int)$f['alumno_id']] = $f;
        return $idx;
    }

    /** Extrae el número inicial de una tarea: "4. Ejercicio" → "4", "4.1 Algo" → "4.1" */
    private function extraerNumeroTarea(string $nombre): ?string
    {
        if (preg_match('/^\s*(\d+(?:\.\d+)?)\s*[.\-:)\s]/', $nombre, $m)) {
            return $m[1];
        }
        return null;
    }

    /** Busca alumno completo en mapa [normalizado => array]; delega a buscarEnMapa */
    private function matchAlumnoObj(string $normKey, array $alumnosNorm): ?array
    {
        return $this->buscarEnMapa($normKey, $alumnosNorm);
    }

    /** Suma puntajes máximos por categoría CP/CI/CD; 'total' excluye tareas sin categoría o excluidas del total */
    private function maxPorCategoria(array $tareas): array
    {
        $r = ['CP' => 0, 'CI' => 0, 'CD' => 0, 'total' => 0];
        foreach ($tareas as $t) {
            if (!($t['cuenta_puntaje'] ?? 1)) continue;
            $cat = $t['categoria'] ?? '';
            $pts = (int)($t['puntaje_maximo'] ?? 0);
            if (isset($r[$cat])) { $r[$cat] += $pts; $r['total'] += $pts; }
        }
        return $r;
    }

    /** Extrae params comunes de importación desde $_POST o $_REQUEST */
    private function paramsImportar(string $fuente = 'post'): array
    {
        $src = strtolower($fuente) === 'request' ? $_REQUEST : $_POST;
        return [
            'mcId'    => (int) ($src['mc_id']    ?? 0),
            'etapaId' => (int) ($src['etapa_id'] ?? 0),
            'anioId'  => (int) ($src['anio_id']  ?? 0),
            'tab'     => $src['tab'] ?? 'etapa1',
        ];
    }

    /** Carga asignación o redirige con flash de error */
    private function obtenerAsignacionOFallar(int $mcId, string $fallback = '/planilla'): array
    {
        $asig = $this->modeloCurso->buscarAsignacionPorId($mcId);
        if (!$asig) {
            $this->flash('error', 'Asignación no encontrada.');
            $this->redirigir($fallback);
        }
        return $asig;
    }
}
