<?php

/**
 * Vista de los alumnos. Su sesión vive en $_SESSION['alumno'] y nunca tiene profesor_id ni
 * permisos, así que las demás secciones los tratan como visitantes sin ingresar.
 * Ninguna acción recibe un id de alumno: siempre se usa el correo de la sesión.
 */
class ControladorPortalAlumno extends ControladorBase
{
    public function puntajes(): void
    {
        $alumno = $_SESSION['alumno'] ?? null;
        if (!is_array($alumno) || $alumno['vence'] < time()) {
            $this->cerrar('Iniciá sesión para ver tus puntajes.');
        }
        // Se comprueba en cada visita, no solo al ingresar
        $modelo = new PuntajesAlumno();
        $fichas = $modelo->fichasPorCorreo($alumno['correo']);
        if (!$fichas) {
            $this->cerrar('No encontramos tus puntajes con el correo ' . $alumno['correo'] . '. Avisale a tu docente.');
        }
        if (!(new AccesoAlumno())->vincular($alumno['correo'], $alumno['edumeg_id'], $alumno['nombre'])) {
            $this->cerrar('Ese correo ya está vinculado a otra cuenta de EduMeg. Avisale a tu docente.');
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

    private function cerrar(string $mensaje): never
    {
        unset($_SESSION['alumno']);
        $this->flash('error', $mensaje);
        $this->redirigir('/login');
        exit;
    }

    // ── Personal del colegio: cuentas que ya ingresaron ─────────────────

    public function accesos(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        $accesos = (new AccesoAlumno())->listar();
        $flash   = $this->getFlash();
        require __DIR__ . '/../Vistas/alumno/accesos.php';
    }

    public function accesosDesvincular(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        (new AccesoAlumno())->desvincular((string)($_POST['correo'] ?? ''));
        $this->flash('exito', 'Cuenta desvinculada. El correo queda para la próxima cuenta que ingrese con él.');
        $this->redirigir('/alumnos/accesos');
    }
}
