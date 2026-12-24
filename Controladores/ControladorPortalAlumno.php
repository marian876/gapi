<?php

/**
 * Vista de los alumnos. Su sesión vive en $_SESSION['alumno'] y nunca tiene profesor_id ni
 * permisos, así que las demás secciones los tratan como visitantes sin ingresar.
 * Ninguna acción recibe un id de alumno: siempre se usa el correo de la sesión.
 */
class ControladorPortalAlumno extends ControladorBase
{
    private const DURACION_SEG = 7200;

    public function ingresar(): void
    {
        $acceso = AccesoAlumnoEduMeg::desdeConfiguracion();
        if ($acceso === null) {
            $this->aviso('El ingreso de alumnos todavía no está habilitado.', 503, false);
        }
        $state = bin2hex(random_bytes(32));
        $_SESSION['alumno_state'] = ['valor' => $state, 'vence' => time() + 600];
        header('Referrer-Policy: no-referrer');
        $this->redirigir($acceso->urlIngreso($state));
    }

    public function volver(): void
    {
        header('Referrer-Policy: no-referrer');
        $esperado = $_SESSION['alumno_state'] ?? null;
        unset($_SESSION['alumno_state']);
        $state  = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
        $codigo = is_string($_GET['code']  ?? null) ? $_GET['code']  : '';
        $acceso = AccesoAlumnoEduMeg::desdeConfiguracion();

        if ($acceso === null || !is_array($esperado) || $esperado['vence'] < time()
            || !hash_equals($esperado['valor'], $state) || !AccesoAlumnoEduMeg::codigoValido($codigo)) {
            $this->aviso('El acceso venció. Volvé a ingresar.', 400);
        }
        try {
            $identidad = $acceso->canjear($codigo, $state);
        } catch (DomainException $e) {
            $this->aviso($e->getMessage(), 400);
        }

        // Sesión nueva: no hereda nada de un docente que haya usado el mismo navegador
        $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
        session_regenerate_id(true);
        $_SESSION['alumno'] = $identidad + ['vence' => time() + self::DURACION_SEG];
        $this->redirigir('/alumno');
    }

    public function puntajes(): void
    {
        $alumno = $_SESSION['alumno'] ?? null;
        if (!is_array($alumno) || $alumno['vence'] < time()) {
            unset($_SESSION['alumno']);
            $this->aviso('Ingresá con tu cuenta de EduMeg para ver tus puntajes.', 401);
        }

        $modelo = new PuntajesAlumno();
        $fichas = $modelo->fichasPorCorreo($alumno['correo']);
        if (!$fichas) {
            $this->aviso('No encontramos tus puntajes con el correo ' . $alumno['correo'] . '. Avisale a tu docente.', 404);
        }

        // Se comprueba en cada visita: al quitar el acceso, deja de ver los puntajes enseguida
        $accesos = new AccesoAlumno();
        $accesos->registrar($alumno['correo'], $alumno['edumeg_id'], $alumno['nombre']);
        $estado = $accesos->estado($alumno['correo'], $alumno['edumeg_id']);
        if ($estado === 'otra_cuenta') {
            $this->aviso('Ese correo ya está vinculado a otra cuenta de EduMeg. Avisale a tu docente.', 403);
        }
        if ($estado !== 'habilitado') {
            $this->aviso('Ya registramos tu ingreso. Tu docente tiene que habilitarte para que veas tus puntajes.', 403, false);
        }

        $materias = $modelo->materias($fichas);
        $etapa    = (int)($_GET['etapa'] ?? 0);
        if (!in_array($etapa, [1, 2], true)) {
            $etapa = 1;
            foreach ($materias as $m) {
                if (($m['etapas'][2]['cargados'] ?? 0) > 0) { $etapa = 2; break; }
            }
        }
        $nombre = $fichas[0]['nombre_completo'];
        $curso  = implode(' · ', array_map(
            fn($f) => seccionCorta((string)$f['grado_nombre'], (string)$f['seccion'], $f['especialidad_nombre']),
            $fichas
        ));
        header('Cache-Control: no-store');
        require __DIR__ . '/../Vistas/alumno/puntajes.php';
    }

    public function salir(): void
    {
        unset($_SESSION['alumno'], $_SESSION['alumno_state']);
        session_regenerate_id(true);
        $this->aviso('Cerraste tu sesión en GAPI.', 200);
    }

    // ── Personal del colegio: habilitar o quitar el ingreso ─────────────────

    public function accesos(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        $accesos = (new AccesoAlumno())->listar();
        $flash   = $this->getFlash();
        require __DIR__ . '/../Vistas/alumno/accesos.php';
    }

    public function accesosHabilitar(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        $modelo = new AccesoAlumno();
        $n = 0;
        foreach ((array)($_POST['cuentas'] ?? []) as $cuenta) {
            [$id, $correo] = explode('|', (string)$cuenta, 2) + ['', ''];
            if ($modelo->habilitar($correo, (int)$id, (int)$_SESSION['profesor_id'])) $n++;
        }
        $this->flash($n ? 'exito' : 'error', $n === 1 ? '1 alumno habilitado.' : "$n alumnos habilitados.");
        $this->redirigir('/alumnos/accesos');
    }

    public function accesosQuitar(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        (new AccesoAlumno())->quitar((string)($_POST['correo'] ?? ''));
        $this->flash('exito', 'Acceso quitado. Si vuelve a ingresar, queda pendiente.');
        $this->redirigir('/alumnos/accesos');
    }

    private function aviso(string $mensaje, int $estado, bool $puedeIngresar = true): never
    {
        http_response_code($estado);
        header('Cache-Control: no-store');
        require __DIR__ . '/../Vistas/alumno/aviso.php';
        exit;
    }
}
