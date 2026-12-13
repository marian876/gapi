<?php

class ControladorSolicitudes extends ControladorBase
{
    private SolicitudCuenta $modeloSolicitud;

    public function __construct()
    {
        $this->modeloSolicitud = new SolicitudCuenta();
    }

    public function lista(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        $nivelRevisor = $_SESSION['rol_nivel'];
        $solicitudes  = $this->modeloSolicitud->listarParaRevisor($nivelRevisor);
        $flash        = $this->getFlash();
        require __DIR__ . '/../Vistas/solicitudes/lista.php';
    }

    public function aprobar(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        $id  = (int) ($_POST['id'] ?? 0);
        $sol = $this->modeloSolicitud->buscarPorId($id);

        if (!$sol || $sol['nivel_jerarquia'] <= $_SESSION['rol_nivel']) {
            $this->flash('error', 'No tenés permiso para aprobar esa solicitud.');
            $this->redirigir('/solicitudes');
        }

        $this->modeloSolicitud->aprobar($id, $_SESSION['profesor_id']);
        $this->flash('exito', 'Cuenta aprobada. El usuario ya puede iniciar sesión.');
        $this->redirigir('/solicitudes');
    }

    public function rechazar(): void
    {
        $this->requirePermiso('aprobar_solicitudes');
        $id     = (int) ($_POST['id']    ?? 0);
        $motivo = trim($_POST['motivo']  ?? '');
        $sol    = $this->modeloSolicitud->buscarPorId($id);

        if (!$sol || $sol['nivel_jerarquia'] <= $_SESSION['rol_nivel']) {
            $this->flash('error', 'No tenés permiso para rechazar esa solicitud.');
            $this->redirigir('/solicitudes');
        }

        $this->modeloSolicitud->rechazar($id, $_SESSION['profesor_id'], $motivo);
        $this->flash('exito', 'Solicitud rechazada.');
        $this->redirigir('/solicitudes');
    }
}
