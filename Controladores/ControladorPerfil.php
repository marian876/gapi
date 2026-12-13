<?php

class ControladorPerfil extends ControladorBase
{
    private Profesor $modeloProfesor;
    private Materia  $modeloMateria;

    public function __construct()
    {
        $this->modeloProfesor = new Profesor();
        $this->modeloMateria  = new Materia();
    }

    public function ver(): void
    {
        $this->requireAuth();
        $id       = $_SESSION['profesor_id'];
        $profesor = $this->modeloProfesor->buscarPorId($id);
        $materias = $this->modeloMateria->listarPorProfesor($id);
        $flash    = $this->getFlash();
        require __DIR__ . '/../Vistas/perfil/ver.php';
    }

    public function editarForm(): void
    {
        $this->requireAuth();
        $profesor = $this->modeloProfesor->buscarPorId($_SESSION['profesor_id']);
        $flash    = $this->getFlash();
        require __DIR__ . '/../Vistas/perfil/editar.php';
    }

    public function editarGuardar(): void
    {
        $this->requireAuth();
        $id       = $_SESSION['profesor_id'];
        $nombre   = trim($_POST['nombre']   ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $email    = trim($_POST['email']    ?? '');

        if ($nombre === '' || $apellido === '' || $email === '') {
            $this->flash('error', 'Todos los campos son obligatorios.');
            $this->redirigir('/perfil/editar');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'El email no tiene formato válido.');
            $this->redirigir('/perfil/editar');
        }

        $this->modeloProfesor->actualizarPerfil($id, compact('nombre', 'apellido', 'email'));

        // Actualizar datos en sesión
        $_SESSION['nombre']   = $nombre;
        $_SESSION['apellido'] = $apellido;

        $this->flash('exito', 'Perfil actualizado correctamente.');
        $this->redirigir('/perfil');
    }

    public function contrasenaForm(): void
    {
        $this->requireAuth();
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/perfil/contrasena.php';
    }

    public function contrasenaGuardar(): void
    {
        $this->requireAuth();
        $id       = $_SESSION['profesor_id'];
        $actual   = $_POST['actual']    ?? '';
        $nueva    = $_POST['nueva']     ?? '';
        $confirma = $_POST['confirmar'] ?? '';

        if (!$this->modeloProfesor->verificarPasswordActual($id, $actual)) {
            $this->flash('error', 'La contraseña actual no es correcta.');
            $this->redirigir('/perfil/contrasena');
        }
        if (strlen($nueva) < 8) {
            $this->flash('error', 'La nueva contraseña debe tener al menos 8 caracteres.');
            $this->redirigir('/perfil/contrasena');
        }
        if ($nueva !== $confirma) {
            $this->flash('error', 'Las contraseñas nuevas no coinciden.');
            $this->redirigir('/perfil/contrasena');
        }

        $this->modeloProfesor->cambiarPassword($id, $nueva);
        $this->flash('exito', 'Contraseña cambiada correctamente.');
        $this->redirigir('/perfil');
    }
}
