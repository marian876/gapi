<?php

class ControladorRegistro extends ControladorBase
{
    private SolicitudCuenta $modeloSolicitud;
    private Rol             $modeloRol;

    public function __construct()
    {
        $this->modeloSolicitud = new SolicitudCuenta();
        $this->modeloRol       = new Rol();
    }

    public function formulario(): void
    {
        if (!empty($_SESSION['profesor_id'])) {
            $this->redirigir('/inicio');
        }
        $roles = $this->modeloRol->listarActivosPublico();
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/registro/formulario.php';
    }

    public function guardar(): void
    {
        $nombre   = trim($_POST['nombre']    ?? '');
        $apellido = trim($_POST['apellido']  ?? '');
        $email    = trim($_POST['email']     ?? '');
        $pass     = $_POST['password']       ?? '';
        $confirma = $_POST['confirmar']      ?? '';
        $rolId    = (int) ($_POST['rol_id'] ?? 0);

        if (!$nombre || !$apellido || !$email || !$pass || !$rolId) {
            $this->flash('error', 'Completá todos los campos.');
            $this->redirigir('/registro');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'El email no tiene formato válido.');
            $this->redirigir('/registro');
        }
        if (strlen($pass) < 8) {
            $this->flash('error', 'La contraseña debe tener al menos 8 caracteres.');
            $this->redirigir('/registro');
        }
        if ($pass !== $confirma) {
            $this->flash('error', 'Las contraseñas no coinciden.');
            $this->redirigir('/registro');
        }
        if ($this->modeloSolicitud->emailYaRegistrado($email)) {
            $this->flash('error', 'Ese email ya tiene una cuenta activa. Podés iniciar sesión.');
            $this->redirigir('/login');
        }
        if ($this->modeloSolicitud->emailTieneSolicitudPendiente($email)) {
            $this->flash('error', 'Ya hay una solicitud pendiente para ese email. Esperá la aprobación.');
            $this->redirigir('/registro');
        }

        $this->modeloSolicitud->crear(compact('nombre', 'apellido', 'email', 'rolId') + ['rol_id' => $rolId, 'password' => $pass]);
        $this->flash('exito', 'Tu solicitud fue enviada. Un superior la revisará y recibirás acceso cuando sea aprobada.');
        $this->redirigir('/login');
    }
}
