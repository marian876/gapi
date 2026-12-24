<?php

class ControladorUsuarios extends ControladorBase
{
    private Profesor $modeloProfesor;
    private Rol      $modeloRol;

    public function __construct()
    {
        $this->modeloProfesor = new Profesor();
        $this->modeloRol      = new Rol();
    }

    public function lista(): void
    {
        $this->requirePermiso('gestionar_usuarios');
        $miNivel  = $_SESSION['rol_nivel'];
        $usuarios = $this->modeloProfesor->listarConNivelMayorA($miNivel - 1);
        $flash    = $this->getFlash();
        require __DIR__ . '/../Vistas/usuarios/lista.php';
    }

    public function crearForm(): void
    {
        $this->requirePermiso('gestionar_usuarios');
        $roles = $this->rolesCreables();
        if (empty($roles)) {
            $this->flash('error', 'No tenés permiso para crear ningún tipo de usuario.');
            $this->redirigir('/usuarios');
        }
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/usuarios/formulario.php';
    }

    public function crearGuardar(): void
    {
        $this->requirePermiso('gestionar_usuarios');
        $datos = $this->validarFormulario();
        if (isset($datos['_error'])) {
            $this->flash('error', $datos['_error']);
            $this->redirigir('/usuarios/crear');
        }

        // Verificar que el rol destino sea creable por este usuario
        $rolDestino = $this->modeloRol->buscarPorId((int)$datos['rol_id']);
        if (!$rolDestino || !$this->puedeGestionarRolNivel($rolDestino['nivel_jerarquia'])) {
            $this->flash('error', 'No tenés permiso para crear usuarios con ese rol.');
            $this->redirigir('/usuarios/crear');
        }

        $this->modeloProfesor->crear($datos);
        $this->flash('exito', 'Usuario creado correctamente.');
        $this->redirigir('/usuarios');
    }

    public function editarForm(): void
    {
        $this->requirePermiso('gestionar_usuarios');
        $id       = (int) ($_GET['id'] ?? 0);
        $usuario  = $this->modeloProfesor->buscarPorId($id);
        if (!$usuario || !$this->puedeGestionarRolNivel($usuario['rol_nivel'])) {
            $this->flash('error', 'No podés editar ese usuario.');
            $this->redirigir('/usuarios');
        }
        $roles = $this->rolesCreables();
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/usuarios/formulario.php';
    }

    public function editarGuardar(): void
    {
        $this->requirePermiso('gestionar_usuarios');
        $id      = (int) ($_POST['id'] ?? 0);
        $usuario = $this->modeloProfesor->buscarPorId($id);
        if (!$usuario || !$this->puedeGestionarRolNivel($usuario['rol_nivel'])) {
            $this->flash('error', 'No podés editar ese usuario.');
            $this->redirigir('/usuarios');
        }

        $datos = $this->validarFormulario(edicion: true);
        if (isset($datos['_error'])) {
            $this->flash('error', $datos['_error']);
            $this->redirigir('/usuarios/editar?id=' . $id);
        }

        // El rol nuevo también tiene que ser de menor jerarquía que el propio
        $rolDestino = $this->modeloRol->buscarPorId((int)$datos['rol_id']);
        if (!$rolDestino || !$this->puedeGestionarRolNivel($rolDestino['nivel_jerarquia'])) {
            $this->flash('error', 'No tenés permiso para asignar ese rol.');
            $this->redirigir('/usuarios/editar?id=' . $id);
        }

        $this->modeloProfesor->actualizar($id, $datos);
        $this->flash('exito', 'Usuario actualizado.');
        $this->redirigir('/usuarios');
    }

    public function toggleActivo(): void
    {
        $this->requirePermiso('gestionar_usuarios');
        $id      = (int) ($_POST['id'] ?? 0);
        $usuario = $this->modeloProfesor->buscarPorId($id);
        if (!$usuario || !$this->puedeGestionarRolNivel($usuario['rol_nivel'])) {
            $this->flash('error', 'Operación no permitida.');
            $this->redirigir('/usuarios');
        }
        if ($id === $_SESSION['profesor_id']) {
            $this->flash('error', 'No podés desactivar tu propia cuenta.');
            $this->redirigir('/usuarios');
        }
        $nuevoEstado = $usuario['activo'] ? 0 : 1;
        $this->modeloProfesor->actualizar($id, array_merge($usuario, ['activo' => $nuevoEstado]));
        $estado = $nuevoEstado ? 'activado' : 'desactivado';
        $this->flash('exito', "Usuario $estado correctamente.");
        $this->redirigir('/usuarios');
    }

    private function rolesCreables(): array
    {
        $miNivel = $_SESSION['rol_nivel'];
        $todos   = $this->modeloRol->listarTodos();
        return array_filter($todos, fn($r) => $r['nivel_jerarquia'] > $miNivel);
    }

    private function validarFormulario(bool $edicion = false): array
    {
        $datos = [
            'nombre'   => trim($_POST['nombre']   ?? ''),
            'apellido' => trim($_POST['apellido'] ?? ''),
            'email'    => trim($_POST['email']    ?? ''),
            'rol_id'   => (int) ($_POST['rol_id']  ?? 0),
            'activo'   => (int) ($_POST['activo']  ?? 1),
        ];
        if (!$edicion) {
            $datos['password'] = $_POST['password'] ?? '';
        }

        if ($datos['nombre'] === '' || $datos['apellido'] === '' || $datos['email'] === '') {
            return ['_error' => 'Nombre, apellido y email son obligatorios.'];
        }
        if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
            return ['_error' => 'El email no tiene formato válido.'];
        }
        if (!$edicion && strlen($datos['password']) < 8) {
            return ['_error' => 'La contraseña debe tener al menos 8 caracteres.'];
        }
        if ($datos['rol_id'] === 0) {
            return ['_error' => 'Seleccioná un rol.'];
        }
        return $datos;
    }
}
