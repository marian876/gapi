<?php

class ControladorRoles extends ControladorBase
{
    private Rol $modeloRol;

    public function __construct()
    {
        $this->modeloRol = new Rol();
    }

    public function lista(): void
    {
        $this->requirePermiso('gestionar_roles');
        $roles = $this->modeloRol->listarTodos(soloActivos: false);
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/roles/lista.php';
    }

    public function crearForm(): void
    {
        $this->requirePermiso('gestionar_roles');
        $flash = $this->getFlash();
        $rol   = null;
        require __DIR__ . '/../Vistas/roles/formulario.php';
    }

    public function crearGuardar(): void
    {
        $this->requirePermiso('gestionar_roles');
        $datos = $this->validarFormulario();
        if (isset($datos['_error'])) {
            $this->flash('error', $datos['_error']);
            $this->redirigir('/roles/crear');
        }
        $this->modeloRol->crear($datos);
        $this->flash('exito', 'Rol creado correctamente.');
        $this->redirigir('/roles');
    }

    public function editarForm(): void
    {
        $this->requirePermiso('gestionar_roles');
        $id   = (int) ($_GET['id'] ?? 0);
        $rol  = $this->modeloRol->buscarPorId($id);
        if (!$rol) { $this->redirigir('/roles'); }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/roles/formulario.php';
    }

    public function editarGuardar(): void
    {
        $this->requirePermiso('gestionar_roles');
        $id   = (int) ($_POST['id'] ?? 0);
        $datos = $this->validarFormulario();
        if (isset($datos['_error'])) {
            $this->flash('error', $datos['_error']);
            $this->redirigir('/roles/editar?id=' . $id);
        }
        $this->modeloRol->actualizar($id, $datos);
        $this->flash('exito', 'Rol actualizado.');
        $this->redirigir('/roles');
    }

    public function permisosForm(): void
    {
        $this->requirePermiso('gestionar_permisos');
        $id       = (int) ($_GET['id'] ?? 0);
        $rol      = $this->modeloRol->buscarPorId($id);
        if (!$rol) { $this->redirigir('/roles'); }
        $permisos = $this->modeloRol->listarPermisos($id);
        $flash    = $this->getFlash();
        require __DIR__ . '/../Vistas/roles/permisos.php';
    }

    public function permisosGuardar(): void
    {
        $this->requirePermiso('gestionar_permisos');
        $id          = (int) ($_POST['rol_id'] ?? 0);
        $permisoIds  = array_map('intval', $_POST['permisos'] ?? []);
        $this->modeloRol->actualizarPermisos($id, $permisoIds);
        $this->flash('exito', 'Permisos actualizados correctamente.');
        $this->redirigir('/roles/permisos?id=' . $id);
    }

    private function validarFormulario(): array
    {
        $datos = [
            'nombre'          => trim($_POST['nombre']          ?? ''),
            'descripcion'     => trim($_POST['descripcion']     ?? ''),
            'nivel_jerarquia' => (int) ($_POST['nivel_jerarquia'] ?? 0),
            'activo'          => (int) ($_POST['activo']          ?? 1),
        ];
        if ($datos['nombre'] === '') {
            return ['_error' => 'El nombre del rol es obligatorio.'];
        }
        if ($datos['nivel_jerarquia'] < 1) {
            return ['_error' => 'El nivel de jerarquía debe ser mayor a 0.'];
        }
        return $datos;
    }
}
