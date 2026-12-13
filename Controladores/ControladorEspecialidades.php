<?php

class ControladorEspecialidades extends ControladorBase
{
    private Especialidad $modelo;

    public function __construct()
    {
        $this->modelo = new Especialidad();
    }

    public function lista(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $especialidades = $this->modelo->listarTodas(false);
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/especialidades/lista.php';
    }

    public function crearForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/especialidades/formulario.php';
    }

    public function crearGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $nombre = trim($_POST['nombre'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');

        if ($nombre === '') {
            $this->flash('error', 'El nombre es obligatorio.');
            $this->redirigir('/especialidades/crear');
        }

        try {
            $this->modelo->crear(['nombre' => $nombre, 'descripcion' => $desc]);
            $this->flash('exito', "Especialidad \"$nombre\" creada.");
        } catch (\Exception $e) {
            $this->flash('error', 'Ya existe una especialidad con ese nombre.');
            $this->redirigir('/especialidades/crear');
        }
        $this->redirigir('/especialidades');
    }

    public function editarForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id = (int) ($_GET['id'] ?? 0);
        $especialidad = $this->modelo->buscarPorId($id);
        if (!$especialidad) {
            $this->flash('error', 'Especialidad no encontrada.');
            $this->redirigir('/especialidades');
        }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/especialidades/formulario.php';
    }

    public function editarGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');
        $activo = isset($_POST['activo']) ? 1 : 0;

        if ($nombre === '') {
            $this->flash('error', 'El nombre es obligatorio.');
            $this->redirigir('/especialidades/editar?id=' . $id);
        }

        $this->modelo->actualizar($id, ['nombre' => $nombre, 'descripcion' => $desc, 'activo' => $activo]);
        $this->flash('exito', 'Especialidad actualizada.');
        $this->redirigir('/especialidades');
    }

    public function toggleActivo(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id  = (int) ($_POST['id']     ?? 0);
        $val = (int) ($_POST['activo'] ?? 0);
        $esp = $this->modelo->buscarPorId($id);
        if ($esp) {
            $this->modelo->actualizar($id, [
                'nombre'      => $esp['nombre'],
                'descripcion' => $esp['descripcion'],
                'activo'      => $val ? 0 : 1,
            ]);
        }
        $this->redirigir('/especialidades');
    }
}
