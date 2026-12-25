<?php

class ControladorAuth extends ControladorBase
{
    private Profesor $modeloProfesor;
    private Rol      $modeloRol;

    public function __construct()
    {
        $this->modeloProfesor = new Profesor();
        $this->modeloRol      = new Rol();
    }

    /**
     * Hash bcrypt válido de una cadena aleatoria. Cuando el email no existe se verifica
     * contra este hash igual, así la respuesta tarda lo mismo y no se puede deducir
     * qué emails están registrados midiendo el tiempo.
     */
    private const HASH_SENUELO = '$2y$12$ghxukx8wJH1l23Kkmwrr2.lyuX1UtF9zCw9AzzTdtARmvjbKIMSEe';
    private const MAX_INTENTOS = 5;    // intentos fallidos permitidos por IP…
    private const VENTANA_SEG  = 900;  // …dentro de 15 minutos
    private const SESION_ALUMNO_SEG = 7200;

    /** Archivo temporal con el contador de intentos fallidos de esta IP. */
    private function archivoIntentos(): string
    {
        return sys_get_temp_dir() . '/gapi_login_' . sha1($_SERVER['REMOTE_ADDR'] ?? 'desconocida') . '.json';
    }

    private function intentosFallidos(): int
    {
        $f = $this->archivoIntentos();
        if (!is_file($f)) return 0;
        $d = json_decode((string)@file_get_contents($f), true);
        if (!is_array($d) || (time() - (int)($d['desde'] ?? 0)) > self::VENTANA_SEG) return 0;
        return (int)($d['n'] ?? 0);
    }

    private function registrarIntentoFallido(): void
    {
        $n     = $this->intentosFallidos();
        $d     = $n > 0 ? json_decode((string)@file_get_contents($this->archivoIntentos()), true) : null;
        $desde = (int)($d['desde'] ?? time());
        @file_put_contents($this->archivoIntentos(), json_encode(['n' => $n + 1, 'desde' => $desde]), LOCK_EX);
    }

    private function limpiarIntentos(): void
    {
        @unlink($this->archivoIntentos());
    }

    public function mostrarLogin(): void
    {
        if (!empty($_SESSION['profesor_id'])) {
            $this->redirigir('/inicio');
        }
        if (!empty($_SESSION['alumno'])) {
            $this->redirigir('/alumno');
        }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/auth/login.php';
    }

    public function procesarLogin(): void
    {
        $email      = trim($_POST['email']      ?? '');
        $contrasena =      $_POST['contrasena'] ?? '';

        if ($email === '' || $contrasena === '') {
            $this->flash('error', 'Completá email y contraseña.');
            $this->redirigir('/login');
        }

        // Primero las cuentas de GAPI; si el correo no es del personal, se comprueba en EduMeg.
        // Va antes del freno por IP: el colegio comparte una sola y EduMeg tiene su propio freno.
        $profesor = $this->modeloProfesor->buscarPorEmail($email);
        $edumeg   = $profesor === null ? AccesoAlumnoEduMeg::desdeConfiguracion() : null;
        if ($edumeg !== null) {
            $this->ingresarAlumno($edumeg, $email, $contrasena);
        }

        // Freno a fuerza bruta: tras MAX_INTENTOS fallos seguidos desde la misma IP, esperar.
        if ($this->intentosFallidos() >= self::MAX_INTENTOS) {
            $this->flash('error', 'Demasiados intentos fallidos. Esperá 15 minutos y volvé a intentar.');
            $this->redirigir('/login');
        }

        // Verificar SIEMPRE (con el hash señuelo si el email no existe) para no filtrar por tiempo.
        $coincide = password_verify($contrasena, $profesor['password_hash'] ?? self::HASH_SENUELO);
        if ($profesor === null || !$coincide) {
            $this->registrarIntentoFallido();
            $this->flash('error', 'Email o contraseña incorrectos.');
            $this->redirigir('/login');
        }

        $this->limpiarIntentos();
        session_regenerate_id(true);
        unset($_SESSION['alumno']);

        $_SESSION['profesor_id'] = $profesor['id'];
        $_SESSION['nombre']      = $profesor['nombre'];
        $_SESSION['apellido']    = $profesor['apellido'];
        $_SESSION['rol_id']      = $profesor['rol_id'];
        $_SESSION['rol_nombre']  = $profesor['rol_nombre'];
        $_SESSION['rol_nivel']   = $profesor['rol_nivel'];
        $_SESSION['permisos']    = $this->modeloRol->clavesPermisoPorRolId($profesor['rol_id']);

        $this->redirigir('/inicio');
    }

    private function ingresarAlumno(AccesoAlumnoEduMeg $edumeg, string $email, #[\SensitiveParameter] string $contrasena): never
    {
        try {
            $alumno = $edumeg->comprobar($email, $contrasena, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
        } catch (DomainException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir('/login');
            exit;
        }
        // Sesión nueva, sin permisos ni datos de quien haya usado antes el navegador
        $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        $_SESSION['alumno'] = $alumno + ['vence' => time() + self::SESION_ALUMNO_SEG];
        $this->redirigir('/alumno');
        exit;
    }

    public function inicio(): void
    {
        $this->requireAuth();
        $flash = $this->getFlash();

        $pendientesSolicitudes = 0;
        $avisos                = [];

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();

        if (in_array('aprobar_solicitudes', $_SESSION['permisos'] ?? [], true)) {
            $pendientesSolicitudes = (int)$db
                ->query("SELECT COUNT(*) FROM solicitudes_cuenta WHERE estado = 'pendiente'")
                ->fetchColumn();
        }

        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');
        $mcFiltro   = (int)($_GET['mc_id'] ?? 0);
        // Si el docente nunca tocó el selector de etapa esta sesión, se detecta sola:
        // si ya hay datos cargados en la 2da etapa, esa pasa a ser la "actual".
        $etapaPanel = isset($_SESSION['panel_etapa'])
            ? (int) $_SESSION['panel_etapa']
            : (($anioId && $this->hayDatosEnEtapa2($anioId, $profesorId, $esAdmin)) ? 2 : 1);
        // Guardar el valor detectado para que el botón de alternar etapa
        // (que solo invierte 1↔2) parta siempre del valor realmente mostrado.
        $_SESSION['panel_etapa'] = $etapaPanel;

        if ($anioId) {
            // Una sola query: lista de cursos para el selector + conteos de notas por etapa
            $sqlPanel = "
                SELECT mc.id, m.nombre AS materia,
                       g.nombre AS grado_nombre, c.seccion, e.nombre AS especialidad_nombre,
                       COUNT(DISTINCT CASE WHEN re.nota = 1 THEN re.alumno_id END) AS cant_nota1,
                       COUNT(DISTINCT CASE WHEN re.nota = 2 THEN re.alumno_id END) AS cant_nota2,
                       COUNT(DISTINCT CASE WHEN re.nota = 3 THEN re.alumno_id END) AS cant_nota3,
                       COUNT(DISTINCT CASE WHEN re.nota = 4 THEN re.alumno_id END) AS cant_nota4,
                       COUNT(DISTINCT CASE WHEN re.nota = 5 THEN re.alumno_id END) AS cant_nota5
                FROM materia_curso mc
                JOIN cursos c     ON c.id = mc.curso_id
                JOIN materias m   ON m.id = mc.materia_id
                LEFT JOIN grados        g ON g.id = c.grado_id
                LEFT JOIN especialidades e ON e.id = c.especialidad_id
                LEFT JOIN (
                    SELECT materia_curso_id, MIN(id) AS etapa1_id, MAX(id) AS etapa2_id
                    FROM etapas GROUP BY materia_curso_id
                ) ep ON ep.materia_curso_id = mc.id
                LEFT JOIN resultado_etapa re
                    ON re.etapa_id = CASE WHEN ? = 2 THEN ep.etapa2_id ELSE ep.etapa1_id END
                WHERE c.anio_academico_id = ?
            ";
            $paramsPanel = [$etapaPanel, $anioId];
            if (!$esAdmin) {
                $sqlPanel .= " AND mc.profesor_id = ?";
                $paramsPanel[] = $profesorId;
            }
            $sqlPanel .= " GROUP BY mc.id, m.nombre, g.nombre, c.seccion, e.nombre
                           ORDER BY g.id, e.nombre, c.seccion, m.nombre";

            $stmtP       = $db->prepare($sqlPanel);
            $stmtP->execute($paramsPanel);
            $filasCursos = $stmtP->fetchAll();

            $cursosPanel = $filasCursos;

            // Sumar conteos en PHP; si hay filtro mc_id, solo cuenta ese curso
            $totales = array_fill(1, 5, 0);
            foreach ($filasCursos as $fila) {
                if ($mcFiltro > 0 && (int)$fila['id'] !== $mcFiltro) {
                    continue;
                }
                for ($n = 1; $n <= 5; $n++) {
                    $totales[$n] += (int)$fila["cant_nota$n"];
                }
            }
            $etapaLabel = $etapaPanel === 2 ? '2da Etapa' : '1ra Etapa';
            foreach (range(1, 5) as $n) {
                $avisos["nota$n"] = [
                    'cantidad'    => $totales[$n],
                    'etapa_label' => $etapaLabel,
                    'nota'        => $n,
                ];
            }

            // Variaciones: compara nota del snapshot (historico_notas) vs nota actual en planilla
            $vmcFiltro = (int)($_GET['vm_id'] ?? 0);

            // Solo períodos cerrados que tienen snapshot en historico_notas
            $stmtPer = $db->prepare("
                SELECT DISTINCT pa.id, pa.numero, pa.etapa, pa.fecha_fin
                FROM periodos_anecdoticos pa
                JOIN historico_notas hn ON hn.periodo_id = pa.id
                WHERE pa.anio_academico_id = ?
                ORDER BY pa.numero
            ");
            $stmtPer->execute([$anioId]);
            $todosLosPer  = $stmtPer->fetchAll();
            $periodosMapa = [];
            foreach ($todosLosPer as $p) {
                $periodosMapa[(int)$p['numero']] = $p;
            }

            $bajo = 0; $subio = 0; $vRegDesde = 0; $periodoId = 0;

            if (!empty($todosLosPer)) {
                $defRegDesde = (int)$todosLosPer[count($todosLosPer) - 1]['numero'];
                $vRegDesde = isset($_GET['v_reg_desde']) && $_GET['v_reg_desde'] !== ''
                    ? (int)$_GET['v_reg_desde'] : $defRegDesde;

                $perD = $periodosMapa[$vRegDesde] ?? $todosLosPer[count($todosLosPer) - 1];
                $vRegDesde    = (int)$perD['numero'];
                $periodoId    = (int)$perD['id'];
                $periodoEtapa = (int)$perD['etapa'];

                $baseVar = "
                    SELECT
                        COUNT(DISTINCT CASE WHEN re_act.nota < hn.nota THEN hn.alumno_id END) AS cant_bajo,
                        COUNT(DISTINCT CASE WHEN re_act.nota > hn.nota THEN hn.alumno_id END) AS cant_subio
                    FROM historico_notas hn
                    JOIN materia_curso mc ON mc.id = hn.materia_curso_id
                    JOIN cursos c ON c.id = mc.curso_id
                    JOIN (
                        SELECT re.alumno_id, re.nota, et.materia_curso_id,
                               DENSE_RANK() OVER (PARTITION BY et.materia_curso_id ORDER BY et.id) AS etapa_rank
                        FROM resultado_etapa re
                        JOIN etapas et ON et.id = re.etapa_id
                        WHERE re.nota IS NOT NULL
                    ) re_act ON re_act.materia_curso_id = mc.id
                             AND re_act.alumno_id = hn.alumno_id
                             AND re_act.etapa_rank = :etapa
                    WHERE hn.periodo_id = :periodo_id
                      AND c.anio_academico_id = :anio
                ";
                $paramsVar = ['etapa' => $periodoEtapa, 'periodo_id' => $periodoId, 'anio' => $anioId];
                if (!$esAdmin)      { $baseVar .= " AND mc.profesor_id = :prof"; $paramsVar['prof'] = $profesorId; }
                if ($vmcFiltro > 0) { $baseVar .= " AND mc.id = :mc";            $paramsVar['mc']   = $vmcFiltro; }

                $stmtVar = $db->prepare($baseVar);
                $stmtVar->execute($paramsVar);
                $rowVar = $stmtVar->fetch();
                $bajo  = (int)($rowVar['cant_bajo']  ?? 0);
                $subio = (int)($rowVar['cant_subio'] ?? 0);
            }

            $variaciones = [
                'bajo'       => $bajo,
                'subio'      => $subio,
                'vm_id'      => $vmcFiltro,
                'reg_desde'  => $vRegDesde,
                'periodo_id' => $periodoId,
                'periodos'   => $todosLosPer,
            ];
        }

        require __DIR__ . '/../Vistas/auth/inicio.php';
    }

    /** Vista de detalle: lista cursos y alumnos con la nota indicada (?n=1..5) */
    public function panelNota(): void
    {
        $this->requireAuth();

        $nota = max(1, min(5, (int)($_GET['n'] ?? 1)));

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');
        $etapaPanel = isset($_SESSION['panel_etapa'])
            ? (int) $_SESSION['panel_etapa']
            : (($anioId && $this->hayDatosEnEtapa2($anioId, $profesorId, $esAdmin)) ? 2 : 1);
        $_SESSION['panel_etapa'] = $etapaPanel;

        $base = "
            SELECT
                mc.id                   AS mc_id,
                m.nombre                AS materia,
                g.nombre                AS grado_nombre,
                e.nombre                AS especialidad_nombre,
                c.seccion,
                a.id                    AS alumno_id,
                a.nombre_completo       AS alumno,
                re.etapa_id,
                re.observacion
            FROM materia_curso mc
            JOIN cursos c     ON c.id  = mc.curso_id
            JOIN materias m   ON m.id  = mc.materia_id
            LEFT JOIN grados        g  ON g.id  = c.grado_id
            LEFT JOIN especialidades e ON e.id  = c.especialidad_id
            JOIN (
                SELECT materia_curso_id, MIN(id) AS etapa1_id, MAX(id) AS etapa2_id
                FROM etapas GROUP BY materia_curso_id
            ) ep ON ep.materia_curso_id = mc.id
            JOIN resultado_etapa re
                ON re.etapa_id = CASE WHEN ? = 2 THEN ep.etapa2_id ELSE ep.etapa1_id END
                AND re.nota = ?
            JOIN alumnos a ON a.id = re.alumno_id
            WHERE c.anio_academico_id = ?
        ";

        $mcFiltro = (int)($_GET['mc_id'] ?? 0);
        $params   = [$etapaPanel, $nota, $anioId];
        if (!$esAdmin)     { $base .= " AND mc.profesor_id = ?"; $params[] = $profesorId; }
        if ($mcFiltro > 0) { $base .= " AND mc.id = ?";          $params[] = $mcFiltro;   }
        $base .= " ORDER BY g.id, e.nombre, c.seccion, m.nombre, a.nombre_completo";
        $stmt = $db->prepare($base);
        $stmt->execute($params);

        $cursosMap = [];
        foreach ($stmt->fetchAll() as $row) {
            $id = $row['mc_id'];
            if (!isset($cursosMap[$id])) {
                $cursosMap[$id] = [
                    'mc_id'               => $id,
                    'materia'             => $row['materia'],
                    'grado_nombre'        => $row['grado_nombre'],
                    'especialidad_nombre' => $row['especialidad_nombre'],
                    'seccion'             => $row['seccion'],
                    'alumnos'             => [],
                ];
            }
            $cursosMap[$id]['alumnos'][] = [
                'nombre'      => $row['alumno'],
                'alumno_id'   => (int)$row['alumno_id'],
                'etapa_id'    => (int)$row['etapa_id'],
                'observacion' => $row['observacion'] ?? '',
            ];
        }

        $cursos     = array_values($cursosMap);
        $etapaLabel = $etapaPanel === 2 ? '2da Etapa' : '1ra Etapa';
        $etapaTab   = $etapaPanel === 2 ? 'etapa2' : 'etapa1';

        require __DIR__ . '/../Vistas/auth/panel_nota.php';
    }

    public function panelVariacion(): void
    {
        $this->requireAuth();

        $tipo      = $_GET['tipo'] ?? 'bajo';
        $vmcFiltro = (int)($_GET['vm_id']       ?? 0);
        $vRegDesde = (int)($_GET['v_reg_desde'] ?? 0);

        $db         = Database::conexion();
        $anioId = $this->anioActivoId();
        $profesorId = $this->profesorIdEfectivo();
        $esAdmin    = $this->tienePermiso('gestionar_cursos');

        // Período seleccionado (por número de registro)
        $perD = null;
        if ($vRegDesde > 0) {
            $stmtPer = $db->prepare("
                SELECT pa.id, pa.numero, pa.etapa
                FROM periodos_anecdoticos pa
                JOIN historico_notas hn ON hn.periodo_id = pa.id
                WHERE pa.anio_academico_id = ? AND pa.numero = ?
                LIMIT 1
            ");
            $stmtPer->execute([$anioId, $vRegDesde]);
            $perD = $stmtPer->fetch() ?: null;
        }
        // Fallback: último período con snapshot
        if (!$perD) {
            $stmtUlt = $db->prepare("
                SELECT pa.id, pa.numero, pa.etapa
                FROM periodos_anecdoticos pa
                JOIN historico_notas hn ON hn.periodo_id = pa.id
                WHERE pa.anio_academico_id = ?
                ORDER BY pa.numero DESC
                LIMIT 1
            ");
            $stmtUlt->execute([$anioId]);
            $perD = $stmtUlt->fetch() ?: null;
        }

        $cursos       = [];
        $periodoLabel = '';

        if ($perD) {
            $periodoId    = (int)$perD['id'];
            $vRegDesde    = (int)$perD['numero'];
            $periodoEtapa = (int)$perD['etapa'];
            $periodoLabel = "Registro $vRegDesde";
            $comparador   = $tipo === 'subio' ? '>' : '<';

            $base = "
                SELECT
                    mc.id                   AS mc_id,
                    m.nombre                AS materia,
                    g.nombre                AS grado_nombre,
                    e.nombre                AS especialidad_nombre,
                    c.seccion,
                    a.id                    AS alumno_id,
                    a.nombre_completo       AS alumno,
                    hn.nota                 AS nota1,
                    re_act.nota             AS nota2,
                    re_act.etapa_id,
                    re_act.observacion
                FROM historico_notas hn
                JOIN materia_curso mc ON mc.id = hn.materia_curso_id
                JOIN cursos c         ON c.id  = mc.curso_id
                JOIN materias m       ON m.id  = mc.materia_id
                LEFT JOIN grados        g ON g.id = c.grado_id
                LEFT JOIN especialidades e ON e.id = c.especialidad_id
                JOIN alumnos a ON a.id = hn.alumno_id
                JOIN (
                    SELECT re.alumno_id, re.nota, re.etapa_id, re.observacion, et.materia_curso_id,
                           DENSE_RANK() OVER (PARTITION BY et.materia_curso_id ORDER BY et.id) AS etapa_rank
                    FROM resultado_etapa re
                    JOIN etapas et ON et.id = re.etapa_id
                    WHERE re.nota IS NOT NULL
                ) re_act ON re_act.materia_curso_id = mc.id
                         AND re_act.alumno_id = hn.alumno_id
                         AND re_act.etapa_rank = :etapa
                WHERE hn.periodo_id = :periodo_id
                  AND re_act.nota $comparador hn.nota
                  AND c.anio_academico_id = :anio
            ";
            $params = ['etapa' => $periodoEtapa, 'periodo_id' => $periodoId, 'anio' => $anioId];
            if (!$esAdmin)      { $base .= " AND mc.profesor_id = :prof"; $params['prof'] = $profesorId; }
            if ($vmcFiltro > 0) { $base .= " AND mc.id = :mc";            $params['mc']   = $vmcFiltro; }
            $base .= " ORDER BY g.id, e.nombre, c.seccion, m.nombre, a.nombre_completo";

            $stmt = $db->prepare($base);
            $stmt->execute($params);

            $cursosMap = [];
            foreach ($stmt->fetchAll() as $row) {
                $id = $row['mc_id'];
                if (!isset($cursosMap[$id])) {
                    $cursosMap[$id] = [
                        'mc_id'               => $id,
                        'materia'             => $row['materia'],
                        'grado_nombre'        => $row['grado_nombre'],
                        'especialidad_nombre' => $row['especialidad_nombre'],
                        'seccion'             => $row['seccion'],
                        'alumnos'             => [],
                    ];
                }
                $cursosMap[$id]['alumnos'][] = [
                    'nombre'      => $row['alumno'],
                    'alumno_id'   => (int)$row['alumno_id'],
                    'etapa_id'    => (int)$row['etapa_id'],
                    'nota1'       => (int)$row['nota1'],
                    'nota2'       => (int)$row['nota2'],
                    'observacion' => $row['observacion'] ?? '',
                ];
            }
            $cursos = array_values($cursosMap);
        }

        $esSubio  = $tipo === 'subio';
        $etapaTab = 'etapa2';

        require __DIR__ . '/../Vistas/auth/panel_variacion.php';
    }

    public function toggleEtapa(): void
    {
        $this->requireAuth();
        $actual = (int)($_SESSION['panel_etapa'] ?? 1);
        $_SESSION['panel_etapa'] = $actual === 1 ? 2 : 1;
        $this->redirigir('/inicio');
    }

    /** ¿Ya hay al menos una nota cargada en la 2da etapa de algún curso del docente (o de todos, si es admin)? */
    private function hayDatosEnEtapa2(int $anioId, int $profesorId, bool $esAdmin): bool
    {
        $sql = "
            SELECT 1
            FROM etapas et
            JOIN (
                SELECT materia_curso_id, MAX(id) AS etapa2_id
                FROM etapas GROUP BY materia_curso_id
            ) ep ON ep.etapa2_id = et.id
            JOIN materia_curso mc ON mc.id = et.materia_curso_id
            JOIN cursos c         ON c.id  = mc.curso_id
            JOIN resultado_etapa re ON re.etapa_id = et.id
            WHERE c.anio_academico_id = ?
        ";
        $params = [$anioId];
        if (!$esAdmin) {
            $sql     .= " AND mc.profesor_id = ?";
            $params[] = $profesorId;
        }
        $sql .= " LIMIT 1";

        $stmt = Database::conexion()->prepare($sql);
        $stmt->execute($params);
        return (bool) $stmt->fetchColumn();
    }

    public function logout(): void
    {
        $_SESSION = [];
        // Invalidar también la cookie de sesión en el navegador, no solo los datos del servidor
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        $this->redirigir('/login');
    }
}
