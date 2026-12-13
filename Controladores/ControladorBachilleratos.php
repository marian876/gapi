<?php

class ControladorBachilleratos extends ControladorBase
{
    private Bachillerato $modelo;

    public function __construct()
    {
        $this->modelo = new Bachillerato();
    }

    public function lista(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $bachilleratos = $this->modelo->listarTodos(false);
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/bachilleratos/lista.php';
    }

    public function crearForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $bachillerato = null;
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/bachilleratos/formulario.php';
    }

    public function crearGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $nombre = trim($_POST['nombre']      ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');

        if ($nombre === '') {
            $this->flash('error', 'El nombre es obligatorio.');
            $this->redirigir('/bachilleratos/crear');
        }
        try {
            $this->modelo->crear(['nombre' => $nombre, 'descripcion' => $desc]);
            $this->flash('exito', "Bachillerato \"$nombre\" creado.");
        } catch (\Exception $e) {
            $this->flash('error', 'Ya existe un bachillerato con ese nombre.');
            $this->redirigir('/bachilleratos/crear');
        }
        $this->redirigir('/bachilleratos');
    }

    public function editarForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id = (int) ($_GET['id'] ?? 0);
        $bachillerato = $this->modelo->buscarPorId($id);
        if (!$bachillerato) {
            $this->flash('error', 'Bachillerato no encontrado.');
            $this->redirigir('/bachilleratos');
        }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/bachilleratos/formulario.php';
    }

    public function editarGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_POST['id']          ?? 0);
        $nombre = trim($_POST['nombre']         ?? '');
        $desc   = trim($_POST['descripcion']    ?? '');
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '') {
            $this->flash('error', 'El nombre es obligatorio.');
            $this->redirigir('/bachilleratos/editar?id=' . $id);
        }
        $this->modelo->actualizar($id, ['nombre' => $nombre, 'descripcion' => $desc, 'activo' => $activo]);
        $this->flash('exito', 'Bachillerato actualizado.');
        $this->redirigir('/bachilleratos');
    }

    public function eliminar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id = (int) ($_POST['id'] ?? 0);
        try {
            $this->modelo->eliminar($id);
            $this->flash('exito', 'Bachillerato eliminado.');
        } catch (\Exception $e) {
            $this->flash('error', 'No se puede eliminar: el bachillerato ya está asignado a cursos o materias. Podés desactivarlo en su lugar.');
        }
        $this->redirigir('/bachilleratos');
    }

    public function toggleActivo(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id = (int) ($_POST['id'] ?? 0);
        $this->modelo->toggleActivo($id);
        $this->redirigir('/bachilleratos');
    }
}
