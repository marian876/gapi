<?php

class ControladorAlumnos extends ControladorBase
{
    public function lista(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $modeloAnio  = new AnioAcademico();
        $modeloCurso = new Curso();
        $modeloAlumno = new Alumno();

        $anioActivo = $modeloAnio->obtenerActivo();
        $anios      = $modeloAnio->listarTodos();
        $anioId     = (int) ($_GET['anio_id'] ?? $anioActivo['id'] ?? 0);

        $secciones = $anioId ? $modeloCurso->listarSeccionesPorAnio($anioId) : [];
        foreach ($secciones as &$s) {
            $alumnos = $modeloAlumno->listarCompletoPorCurso((int)$s['id']);
            $s['total_alumnos']   = count($alumnos);
            $s['alumnos_nombres'] = implode('|', array_map(
                fn($a) => mb_strtolower($a['nombre_registro'] ?: $a['nombre_completo'], 'UTF-8'),
                $alumnos
            ));
        }
        unset($s);

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/alumnos/lista.php';
    }

    public function buscar(): void
    {
        $this->requireAuth();
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();

        $profesorId  = $this->profesorIdEfectivo();
        $esAdmin     = $this->tienePermiso('gestionar_cursos');
        $cursoFiltro = (int)($_GET['curso_id'] ?? 0);

        // Secciones accesibles (distintos cursos, no materia_curso)
        $sqlC = "
            SELECT DISTINCT c.id AS curso_id,
                   g.nombre AS grado_nombre, c.seccion,
                   COALESCE(e.nombre,'') AS especialidad_nombre
            FROM materia_curso mc
            JOIN cursos c ON c.id = mc.curso_id
            LEFT JOIN grados g ON g.id = c.grado_id
            LEFT JOIN especialidades e ON e.id = c.especialidad_id
            WHERE c.anio_academico_id = ?
        ";
        if ($esAdmin) {
            $stmtC = $db->prepare($sqlC . " ORDER BY g.id, e.nombre, c.seccion");
            $stmtC->execute([$anioId]);
        } else {
            $stmtC = $db->prepare($sqlC . " AND mc.profesor_id = ? ORDER BY g.id, e.nombre, c.seccion");
            $stmtC->execute([$anioId, $profesorId]);
        }
        $cursos = $stmtC->fetchAll();

        // Alumnos del curso seleccionado
        $alumnos = [];
        $cursosIds = array_map('intval', array_column($cursos, 'curso_id'));
        if ($cursoFiltro > 0 && ($esAdmin || in_array($cursoFiltro, $cursosIds))) {
            $stmtAl = $db->prepare("
                SELECT a.id, COALESCE(a.nombre_registro, a.nombre_completo) AS nombre
                FROM alumnos a
                WHERE a.curso_id = ?
                ORDER BY nombre
            ");
            $stmtAl->execute([$cursoFiltro]);
            $alumnos = $stmtAl->fetchAll();
        }

        // Precargar todos los alumnos accesibles para búsqueda global
        $todosAlumnos = [];
        if (!empty($cursosIds)) {
            $ph = implode(',', array_fill(0, count($cursosIds), '?'));
            $etiqMap = [];
            foreach ($cursos as $c) {
                $etiqMap[(int)$c['curso_id']] = seccionCorta(
                    $c['grado_nombre'], $c['seccion'], $c['especialidad_nombre'] ?: null
                );
            }
            $stmtAll = $db->prepare(
                "SELECT a.id, COALESCE(a.nombre_registro, a.nombre_completo) AS nombre, a.curso_id
                 FROM alumnos a WHERE a.curso_id IN ($ph) ORDER BY nombre"
            );
            $stmtAll->execute($cursosIds);
            foreach ($stmtAll->fetchAll() as $a) {
                $cId = (int)$a['curso_id'];
                $todosAlumnos[] = [
                    'id'      => (int)$a['id'],
                    'nombre'  => $a['nombre'],
                    'etiq'    => $etiqMap[$cId] ?? '',
                    'adiv_id' => null,
                ];
            }
        }

        // Mapa alumno_id → adiversidad_registros.id para el año activo
        $adivPorAlumno = [];
        try {
            $stmtAdivAll = $db->prepare("
                SELECT alumno_id, id FROM adiversidad_registros
                WHERE anio_academico_id = ? AND alumno_id IS NOT NULL
            ");
            $stmtAdivAll->execute([$anioId]);
            $adivPermitidos = $this->adiversidadPermitidos();
            foreach ($stmtAdivAll->fetchAll() as $r) {
                if ($adivPermitidos !== null && !in_array((int)$r['id'], $adivPermitidos, true)) continue;
                $adivPorAlumno[(int)$r['alumno_id']] = (int)$r['id'];
            }
        } catch (PDOException $e) {
            // Columna alumno_id todavía no existe; migración pendiente
        }

        // Inyectar adiv_id en el array JSON para búsqueda global
        foreach ($todosAlumnos as &$ta) {
            $ta['adiv_id'] = $adivPorAlumno[$ta['id']] ?? null;
        }
        unset($ta);

        require __DIR__ . '/../Vistas/alumnos/buscar.php';
    }

    private function tomarSnapshotsPendientes(PDO $db, int $anioId): void
    {
        // Períodos que ya cerraron y aún no tienen ningún snapshot
        $stmt = $db->prepare("
            SELECT pa.id, pa.etapa
            FROM periodos_anecdoticos pa
            WHERE pa.anio_academico_id = ?
              AND pa.fecha_fin < CURDATE()
              AND NOT EXISTS (
                  SELECT 1 FROM historico_notas hn WHERE hn.periodo_id = pa.id LIMIT 1
              )
        ");
        $stmt->execute([$anioId]);
        $pendientes = $stmt->fetchAll();

        foreach ($pendientes as $per) {
            $db->prepare("
                INSERT IGNORE INTO historico_notas (alumno_id, materia_curso_id, periodo_id, nota, puntaje_total)
                SELECT sub.alumno_id, sub.mc_id, :pid, sub.nota, sub.pt
                FROM (
                    SELECT re.alumno_id, mc.id AS mc_id, re.nota, re.puntaje_total AS pt,
                           DENSE_RANK() OVER (PARTITION BY mc.id ORDER BY et.id) AS en
                    FROM resultado_etapa re
                    JOIN etapas et ON et.id = re.etapa_id
                    JOIN materia_curso mc ON mc.id = et.materia_curso_id
                    JOIN cursos c ON c.id = mc.curso_id
                    WHERE c.anio_academico_id = :anio
                ) sub
                WHERE sub.en = :etapa
            ")->execute([':pid' => $per['id'], ':anio' => $anioId, ':etapa' => (int)$per['etapa']]);
        }
    }

    public function resumen(): void
    {
        $this->requireAuth();
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $alumnoId = (int)($_GET['id'] ?? 0);
        if (!$alumnoId) { $this->redirigir('/inicio'); }

        $db = Database::conexion();

        $anioId = $this->anioActivoId();

        // Datos del alumno
        $stmtAl = $db->prepare("
            SELECT a.*, c.seccion, g.nombre AS grado_nombre,
                   COALESCE(e.nombre,'') AS especialidad_nombre
            FROM alumnos a
            JOIN cursos c ON c.id = a.curso_id
            LEFT JOIN grados g ON g.id = c.grado_id
            LEFT JOIN especialidades e ON e.id = c.especialidad_id
            WHERE a.id = ? AND c.anio_academico_id = ?
        ");
        $stmtAl->execute([$alumnoId, $anioId]);
        $alumno = $stmtAl->fetch();
        if (!$alumno) { $this->redirigir('/inicio'); }

        // Un docente solo puede ver el resumen de alumnos que están en alguno de sus cursos
        if (!$this->esAdmin()) {
            $chkProf = $db->prepare('SELECT 1 FROM materia_curso WHERE curso_id = ? AND profesor_id = ? LIMIT 1');
            $chkProf->execute([(int)$alumno['curso_id'], $this->profesorIdEfectivo()]);
            if (!$chkProf->fetchColumn()) {
                $this->flash('error', 'No tenés acceso a ese alumno.');
                $this->redirigir('/inicio');
            }
        }

        // Notas por etapa (etapa_num via RANK)
        $stmtRe = $db->prepare("
            SELECT mc.id AS mc_id, m.nombre AS materia,
                   g.nombre AS grado_nombre, c.seccion,
                   COALESCE(e.nombre,'') AS especialidad_nombre,
                   RANK() OVER (PARTITION BY mc.id ORDER BY et.id) AS etapa_num,
                   re.nota, re.responsabilidad, re.integracion,
                   re.cp_obtenido, re.ci_obtenido, re.cd_obtenido, re.puntaje_total
            FROM resultado_etapa re
            JOIN etapas et ON et.id = re.etapa_id
            JOIN materia_curso mc ON mc.id = et.materia_curso_id
            JOIN materias m ON m.id = mc.materia_id
            JOIN cursos c ON c.id = mc.curso_id
            LEFT JOIN grados g ON g.id = c.grado_id
            LEFT JOIN especialidades e ON e.id = c.especialidad_id
            WHERE re.alumno_id = ? AND c.anio_academico_id = ?
            ORDER BY m.nombre, et.id
        ");
        $stmtRe->execute([$alumnoId, $anioId]);

        // Nota final por materia
        $stmtRf = $db->prepare("
            SELECT mc.id AS mc_id, rf.nota_final,
                   rf.ex_complementario, rf.ex_regular
            FROM resultado_final rf
            JOIN materia_curso mc ON mc.id = rf.materia_curso_id
            JOIN cursos c ON c.id = mc.curso_id
            WHERE rf.alumno_id = ? AND c.anio_academico_id = ?
        ");
        $stmtRf->execute([$alumnoId, $anioId]);
        $finales = [];
        foreach ($stmtRf->fetchAll() as $rf) {
            $finales[(int)$rf['mc_id']] = $rf;
        }

        // Anotaciones
        $stmtAn = $db->prepare("
            SELECT aa.*, m.nombre AS materia, mc.id AS mc_id
            FROM anotaciones_anecdoticas aa
            JOIN materia_curso mc ON mc.id = aa.materia_curso_id
            JOIN materias m ON m.id = mc.materia_id
            JOIN cursos c ON c.id = mc.curso_id
            WHERE aa.alumno_id = ? AND c.anio_academico_id = ?
            ORDER BY mc.id, aa.fecha DESC
        ");
        $stmtAn->execute([$alumnoId, $anioId]);
        $anotacionesPorMc = [];
        foreach ($stmtAn->fetchAll() as $an) {
            $anotacionesPorMc[(int)$an['mc_id']][] = $an;
        }

        // Snapshot automático de períodos vencidos
        $this->tomarSnapshotsPendientes($db, $anioId);

        // Rangos de fecha por etapa (para filtro en anotaciones)
        $stmtPer = $db->prepare("
            SELECT etapa, MIN(fecha_inicio) AS inicio, MAX(fecha_fin) AS fin
            FROM periodos_anecdoticos
            WHERE anio_academico_id = ?
            GROUP BY etapa ORDER BY etapa
        ");
        $stmtPer->execute([$anioId]);
        $etapaRangos = [];
        foreach ($stmtPer->fetchAll() as $p) {
            $etapaRangos[(int)$p['etapa']] = ['inicio' => $p['inicio'], 'fin' => $p['fin']];
        }

        // Historial de notas al cierre de cada período
        $stmtHist = $db->prepare("
            SELECT hn.materia_curso_id AS mc_id, hn.nota, hn.puntaje_total,
                   pa.numero, pa.etapa, pa.fecha_fin
            FROM historico_notas hn
            JOIN periodos_anecdoticos pa ON pa.id = hn.periodo_id
            WHERE hn.alumno_id = ? AND pa.anio_academico_id = ?
            ORDER BY hn.materia_curso_id, pa.numero
        ");
        $stmtHist->execute([$alumnoId, $anioId]);
        $historialPorMc = [];
        foreach ($stmtHist->fetchAll() as $h) {
            $historialPorMc[(int)$h['mc_id']][] = $h;
        }

        // Tareas y puntajes obtenidos por este alumno
        $stmtTar = $db->prepare("
            SELECT t.id, t.nombre AS tarea_nombre, t.puntaje_maximo, t.fecha_entrega, t.cuenta_puntaje, t.categoria,
                   mc.id AS mc_id,
                   DENSE_RANK() OVER (PARTITION BY mc.id ORDER BY et.id) AS etapa_num,
                   cal.puntos_obtenidos
            FROM tareas t
            JOIN etapas et ON et.id = t.etapa_id
            JOIN materia_curso mc ON mc.id = et.materia_curso_id
            LEFT JOIN calificaciones cal ON cal.tarea_id = t.id AND cal.alumno_id = ?
            WHERE et.materia_curso_id IN (
                SELECT DISTINCT et2.materia_curso_id FROM resultado_etapa re2
                JOIN etapas et2 ON et2.id = re2.etapa_id
                WHERE re2.alumno_id = ?
            )
            ORDER BY mc.id, et.id, t.id
        ");
        $stmtTar->execute([$alumnoId, $alumnoId]);
        $tareasPorMc = [];
        foreach ($stmtTar->fetchAll() as $t) {
            $tareasPorMc[(int)$t['mc_id']][(int)$t['etapa_num']][] = $t;
        }

        // Armar mapa por materia
        $materias = [];
        foreach ($stmtRe->fetchAll() as $row) {
            $mcId = (int)$row['mc_id'];
            if (!isset($materias[$mcId])) {
                $materias[$mcId] = [
                    'mc_id'               => $mcId,
                    'materia'             => $row['materia'],
                    'grado_nombre'        => $row['grado_nombre'],
                    'seccion'             => $row['seccion'],
                    'especialidad_nombre' => $row['especialidad_nombre'],
                    'etapas'              => [],
                    'final'               => $finales[$mcId] ?? null,
                    'anotaciones'         => $anotacionesPorMc[$mcId] ?? [],
                    'tareas'              => $tareasPorMc[$mcId] ?? [],
                    'historial'           => $historialPorMc[$mcId] ?? [],
                ];
            }
            $eNum  = (int)$row['etapa_num'];
            // Máximo posible: solo tareas con categoría y que cuentan para el puntaje
            $maxEt = 0;
            foreach ($tareasPorMc[$mcId][$eNum] ?? [] as $tEt) {
                if (!empty($tEt['categoria']) && ($tEt['cuenta_puntaje'] ?? 1)) {
                    $maxEt += (float)$tEt['puntaje_maximo'];
                }
            }
            $materias[$mcId]['etapas'][$eNum] = [
                'nota'            => $row['nota'],
                'responsabilidad' => $row['responsabilidad'],
                'integracion'     => $row['integracion'],
                'puntaje_total'   => $row['puntaje_total'],
                'puntaje_max'     => $maxEt,
            ];
        }
        // Nota final al día: se calcula de las notas de etapa, igual que en la pestaña Final
        foreach ($materias as &$mat) {
            $n1 = $mat['etapas'][1]['nota'] ?? null;
            $n2 = $mat['etapas'][2]['nota'] ?? null;
            $nf = ControladorAsignaciones::calcularNotaFinal(
                $n1 !== null ? (int)$n1 : null,
                $n2 !== null ? (int)$n2 : null
            );
            if ($mat['final'] !== null || $nf !== null) {
                $mat['final'] = array_merge(['ex_complementario' => null, 'ex_regular' => null], $mat['final'] ?? [], ['nota_final' => $nf]);
            }
        }
        unset($mat);
        // Agregar materias que solo tienen anotaciones (sin notas aún)
        foreach ($anotacionesPorMc as $mcId => $anns) {
            if (!isset($materias[$mcId]) && !empty($anns)) {
                $an = $anns[0];
                $materias[$mcId] = [
                    'mc_id'               => $mcId,
                    'materia'             => $an['materia'],
                    'grado_nombre'        => '',
                    'seccion'             => '',
                    'especialidad_nombre' => '',
                    'etapas'              => [],
                    'final'               => null,
                    'anotaciones'         => $anns,
                    'tareas'              => $tareasPorMc[$mcId] ?? [],
                    'historial'           => $historialPorMc[$mcId] ?? [],
                ];
            }
        }
        usort($materias, fn($a, $b) => strcmp($a['materia'], $b['materia']));

        // Registro de Atención a la Diversidad vinculado a este alumno
        $adivId = null;
        $normFnAdiv = static function(string $s): string {
            return preg_replace('/\s+/', ' ', strtolower(strtr(trim($s), [
                'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
                'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ú'=>'u','Ü'=>'u','Ñ'=>'n',
            ])));
        };
        $fingerFnAdiv = static function(string $s) use ($normFnAdiv): string {
            $words = preg_split('/\s+/', $normFnAdiv($s), -1, PREG_SPLIT_NO_EMPTY);
            sort($words);
            return implode(' ', $words);
        };
        try {
            $stmtAdiv = $db->prepare("
                SELECT id FROM adiversidad_registros
                WHERE alumno_id = ? AND anio_academico_id = ?
                LIMIT 1
            ");
            $stmtAdiv->execute([$alumnoId, $anioId]);
            $adivId = (int)($stmtAdiv->fetchColumn() ?: 0) ?: null;
        } catch (PDOException $e) {
            // La columna alumno_id todavía no existe; migración pendiente
        }
        // Fallback por nombre (maneja diferencias de orden: "Apellido Nombre" vs "Nombre Apellido")
        if (!$adivId && $anioId) {
            try {
                $alumnoNombre = $alumno['nombre_registro'] ?: $alumno['nombre_completo'];
                $alumnoFinger = $fingerFnAdiv($alumnoNombre);
                $stmtAllAdiv  = $db->prepare("SELECT id, nombre_pdf FROM adiversidad_registros WHERE anio_academico_id = ?");
                $stmtAllAdiv->execute([$anioId]);
                foreach ($stmtAllAdiv->fetchAll() as $r) {
                    if ($fingerFnAdiv($r['nombre_pdf']) === $alumnoFinger) {
                        $adivId = (int)$r['id'];
                        break;
                    }
                }
            } catch (PDOException $e) {}
        }
        // Sin acceso al registro: no se muestra el enlace
        if ($adivId && !$this->puedeAccederADiversidad($adivId)) $adivId = null;

        require __DIR__ . '/../Vistas/alumnos/resumen.php';
    }

    public function ver(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId = (int) ($_GET['curso_id'] ?? 0);
        $anioId  = (int) ($_GET['anio_id']  ?? 0);

        $modeloCurso  = new Curso();
        $modeloAlumno = new Alumno();

        $curso = $modeloCurso->buscarPorId($cursoId);
        if (!$curso) {
            $this->flash('error', 'Curso no encontrado.');
            $this->redirigir('/alumnos?anio_id=' . $anioId);
        }

        $alumnos = $modeloAlumno->listarCompletoPorCurso($cursoId);
        $flash   = $this->getFlash();
        require __DIR__ . '/../Vistas/alumnos/ver.php';
    }

    public function exportarCurso(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId = (int)($_GET['curso_id'] ?? 0);
        if (!$cursoId) { $this->redirigir('/alumnos'); }

        $curso = (new Curso())->buscarPorId($cursoId);
        if (!$curso) {
            $this->flash('error', 'Curso no encontrado.');
            $this->redirigir('/alumnos');
        }

        $alumnos = (new Alumno())->listarCompletoPorCurso($cursoId);
        $seccion = seccionCorta($curso['grado_nombre'] ?? '', $curso['seccion'] ?? '', $curso['especialidad_nombre'] ?: null);
        $anioNum = $curso['anio'] ?? date('Y');

        require_once __DIR__ . '/../lib/ExportadorXlsx.php';
        $x = new ExportadorXlsx();

        $x->colWidth(1,  5);
        $x->colWidth(2, 38);
        $x->colWidth(3, 30);

        $x->str(1, 1, 'Curso:', 12);
        $x->str(1, 2, $seccion, 13);
        $x->str(1, 3, 'Año: ' . $anioNum, 13);

        $x->str(2, 1, 'Nº',                      1);
        $x->str(2, 2, 'Apellido(s) y Nombre(s)',  1);
        $x->str(2, 3, 'Email',                    1);

        foreach ($alumnos as $i => $a) {
            $fila   = $i + 3;
            $nombre = $a['nombre_registro'] ?: $a['nombre_completo'];
            $x->num($fila, 1, $i + 1,            3);
            $x->str($fila, 2, $nombre,            4);
            $x->str($fila, 3, $a['email'] ?? '',  4);
        }

        $x->download('Alumnos_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $seccion) . '_' . $anioNum . '.xlsx');
    }

    public function importar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId = (int) ($_POST['curso_id'] ?? 0);
        $anioId  = (int) ($_POST['anio_id']  ?? 0);
        $redir   = "/alumnos/ver?curso_id={$cursoId}&anio_id={$anioId}";

        if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Error al subir el archivo.');
            $this->redirigir($redir);
        }

        $ext = strtolower(pathinfo($_FILES['csv']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            $this->flash('error', 'Solo se permiten archivos CSV.');
            $this->redirigir($redir);
        }

        $handle = fopen($_FILES['csv']['tmp_name'], 'r');
        if (!$handle) {
            $this->flash('error', 'No se pudo leer el archivo.');
            $this->redirigir($redir);
        }

        // Leer la primera línea como texto para manejar BOM de Teams correctamente.
        // fgetcsv falla cuando el BOM precede a la comilla de apertura del campo.
        $primeraLinea = fgets($handle);
        if (!$primeraLinea) { fclose($handle); $this->flash('error', 'Archivo vacío.'); $this->redirigir($redir); }
        $primeraLinea = ltrim($primeraLinea, "\xEF\xBB\xBF");       // quitar BOM
        $headers = str_getcsv(trim($primeraLinea));                  // parsear CSV correctamente
        $headers = array_map(fn($h) => strtolower(trim($h)), $headers);

        $idxFirst = array_search('first name',     $headers);
        $idxLast  = array_search('last name',      $headers);
        $idxEmail = array_search('email address',  $headers);

        if ($idxFirst === false || $idxLast === false || $idxEmail === false) {
            fclose($handle);
            $this->flash('error', 'El archivo debe tener columnas "First Name", "Last Name" y "Email Address".');
            $this->redirigir($redir);
        }

        $modeloAlumno = new Alumno();
        $importados = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $email    = trim($row[$idxEmail] ?? '');
            $nombre   = trim($row[$idxFirst] ?? '');
            $apellido = trim($row[$idxLast]  ?? '');
            if (!$email || !$nombre) continue;

            // Formato: "Apellido(s), Nombre(s)" — igual que la planilla Excel
            $nombreCompleto = $apellido . ', ' . $nombre;
            $modeloAlumno->importarUno($cursoId, $email, $nombreCompleto);
            $importados++;
        }
        fclose($handle);

        $this->flash('exito', "{$importados} alumnos importados correctamente.");
        $this->redirigir($redir);
    }

    public function editarAlumno(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $alumnoId       = (int)($_POST['alumno_id'] ?? 0);
        $cursoId        = (int)($_POST['curso_id']  ?? 0);
        $anioId         = (int)($_POST['anio_id']   ?? 0);
        $nombreCompleto = trim($_POST['nombre_completo'] ?? '');
        $nombreRegistro = trim($_POST['nombre_registro'] ?? '');
        $email          = trim($_POST['email'] ?? '');

        if (!$alumnoId || $nombreCompleto === '') {
            $this->flash('error', 'El nombre es obligatorio.');
            $this->redirigir("/alumnos/ver?curso_id={$cursoId}&anio_id={$anioId}");
        }

        Database::conexion()->prepare(
            "UPDATE alumnos SET nombre_completo = ?, nombre_registro = ?, email = ? WHERE id = ?"
        )->execute([
            $nombreCompleto,
            $nombreRegistro === '' ? null : $nombreRegistro,
            $email,
            $alumnoId,
        ]);

        $this->flash('exito', 'Alumno actualizado.');
        $this->redirigir("/alumnos/ver?curso_id={$cursoId}&anio_id={$anioId}");
    }

    public function importarPdfRegistro(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $anioId  = (int)($_POST['anio_id']  ?? 0);
        $texto   = trim($_POST['texto_extraido'] ?? '');
        $redir   = "/alumnos/ver?curso_id={$cursoId}&anio_id={$anioId}";

        if (!$cursoId || $texto === '') {
            $this->flash('error', 'No se recibió texto del PDF.');
            $this->redirigir($redir);
        }

        $nombresPdf = $this->extraerNombresPdf($texto);
        if (empty($nombresPdf)) {
            $this->flash('error', 'No se encontraron alumnos en el PDF.');
            $this->redirigir($redir);
        }

        $db  = Database::conexion();
        $all = $db->prepare("SELECT id, nombre_completo, nombre_registro FROM alumnos WHERE curso_id = ?");
        $all->execute([$cursoId]);

        $normIdx = [];
        foreach ($all->fetchAll() as $al) {
            $normIdx[$this->normStrAl($al['nombre_completo'])] = $al;
            if (!empty($al['nombre_registro']))
                $normIdx[$this->normStrAl($al['nombre_registro'])] = $al;
        }

        $upd = $db->prepare(
            "UPDATE alumnos SET nombre_registro = ? WHERE id = ? AND (nombre_registro IS NULL OR nombre_registro = '')"
        );
        $ok = 0;
        foreach ($nombresPdf as $nombrePdf) {
            $normPdf = $this->normStrAl($nombrePdf);
            $match   = $normIdx[$normPdf] ?? null;
            if (!$match) {
                foreach ($normIdx as $norm => $al) {
                    if ($this->normCoincideAl($norm, $normPdf)) {
                        $match = $al; break;
                    }
                }
            }
            if ($match) {
                // El PDF ya viene en Title Case, se guarda tal cual
                $upd->execute([$nombrePdf, $match['id']]);
                if ($upd->rowCount()) $ok++;
            }
        }

        $this->flash('exito', "{$ok} nombres del Registro actualizados desde el PDF.");
        $this->redirigir($redir);
    }

    private function extraerNombresPdf(string $texto): array
    {
        $nombres = [];
        foreach (preg_split('/\r?\n/', $texto) as $raw) {
            $linea = trim($raw);
            if ($linea === '') continue;

            if (preg_match('/^\d+\/\d+\s+(.+)$/', $linea, $m)) {
                // Tomar solo tokens que sean letras puras (sin :, dígitos ni abreviaturas)
                $partes  = preg_split('/\s+/', trim($m[1]));
                $limpias = [];
                foreach ($partes as $p) {
                    if ($p === '' || preg_match('/[:\d]/', $p)) break;
                    $limpias[] = $p;
                }
                $nombre = implode(' ', $limpias);
                if (strlen($nombre) > 3) {
                    $nombres[] = $nombre;
                }
            }
        }
        return $nombres;
    }

    private function normCoincideAl(string $a, string $b): bool
    {
        $wa = array_values(array_filter(explode(' ', $a)));
        $wb = array_values(array_filter(explode(' ', $b)));
        if (empty($wa) || empty($wb)) return false;
        [$corto, $largo] = count($wa) <= count($wb) ? [$wa, $wb] : [$wb, $wa];
        return count(array_intersect($corto, $largo)) === count($corto);
    }

    private function normStrAl(string $s): string
    {
        $s = mb_strtoupper($s, 'UTF-8');
        $s = str_replace(
            ['Á','É','Í','Ó','Ú','Ü','Ñ','À','È','Ì','Ò','Ù','Ä','Ë','Ï','Ö',
             'á','é','í','ó','ú','ü','ñ','à','è','ì','ò','ù','ä','ë','ï','ö'],
            ['A','E','I','O','U','U','N','A','E','I','O','U','A','E','I','O',
             'A','E','I','O','U','U','N','A','E','I','O','U','A','E','I','O'],
            $s
        );
        $s = preg_replace('/[^A-Z ]/u', ' ', $s);
        return preg_replace('/\s+/', ' ', trim($s));
    }

    public function guardarNombresRegistro(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId = (int)($_POST['curso_id'] ?? 0);
        $anioId  = (int)($_POST['anio_id']  ?? 0);
        $ids     = $_POST['ids']              ?? [];
        $nombres = $_POST['nombres_registro'] ?? [];

        (new Alumno())->guardarNombresRegistro($ids, $nombres);

        $this->flash('exito', 'Nombres del Registro actualizados.');
        $this->redirigir("/alumnos/ver?curso_id={$cursoId}&anio_id={$anioId}");
    }

    public function eliminarAlumno(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $alumnoId = (int) ($_POST['alumno_id'] ?? 0);
        $cursoId  = (int) ($_POST['curso_id']  ?? 0);
        $anioId   = (int) ($_POST['anio_id']   ?? 0);

        if ($alumnoId) {
            $modeloAlumno = new Alumno();
            if ($modeloAlumno->tienCalificaciones($alumnoId)) {
                $this->flash('error', 'No se puede eliminar: el alumno ya tiene calificaciones registradas.');
            } else {
                $modeloAlumno->eliminar($alumnoId);
                $this->flash('exito', 'Alumno eliminado.');
            }
        }
        $this->redirigir("/alumnos/ver?curso_id={$cursoId}&anio_id={$anioId}");
    }
}
