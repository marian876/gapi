<?php

class ControladorMaterias extends ControladorBase
{
    private Materia      $modeloMateria;
    private Bachillerato $modeloBachillerato;

    public function __construct()
    {
        $this->modeloMateria      = new Materia();
        $this->modeloBachillerato = new Bachillerato();
    }

    public function lista(): void
    {
        $this->requirePermiso('gestionar_materias');
        $materias = $this->modeloMateria->listarTodas();
        $flash    = $this->getFlash();
        require __DIR__ . '/../Vistas/materias/lista.php';
    }

    public function crearForm(): void
    {
        $this->requirePermiso('crear_materias');
        $materia       = null;
        $bachilleratos = $this->modeloBachillerato->listarActivosPublico();
        $flash         = $this->getFlash();
        require __DIR__ . '/../Vistas/materias/formulario.php';
    }

    public function crearGuardar(): void
    {
        $this->requirePermiso('crear_materias');
        $datos = $this->validarFormulario();
        if (isset($datos['_error'])) {
            $this->flash('error', $datos['_error']);
            $this->redirigir('/materias/crear');
        }
        $this->modeloMateria->crear($datos);
        $this->flash('exito', 'Materia creada correctamente.');
        $this->redirigir('/materias');
    }

    public function editarForm(): void
    {
        $this->requirePermiso('gestionar_materias');
        $id      = (int) ($_GET['id'] ?? 0);
        $materia = $this->modeloMateria->buscarPorId($id);
        if (!$materia) { $this->redirigir('/materias'); }
        $bachilleratos = $this->modeloBachillerato->listarActivosPublico();
        $flash         = $this->getFlash();
        require __DIR__ . '/../Vistas/materias/formulario.php';
    }

    public function editarGuardar(): void
    {
        $this->requirePermiso('gestionar_materias');
        $id    = (int) ($_POST['id'] ?? 0);
        $datos = $this->validarFormulario();
        if (isset($datos['_error'])) {
            $this->flash('error', $datos['_error']);
            $this->redirigir('/materias/editar?id=' . $id);
        }
        $this->modeloMateria->actualizar($id, $datos);
        $this->flash('exito', 'Materia actualizada.');
        $this->redirigir('/materias');
    }

    public function eliminar(): void
    {
        $this->requirePermiso('gestionar_materias');
        $id = (int) ($_POST['id'] ?? 0);
        $this->modeloMateria->eliminar($id);
        $this->flash('exito', 'Materia eliminada.');
        $this->redirigir('/materias');
    }

    private function validarFormulario(): array
    {
        $ciclo         = trim($_POST['ciclo']           ?? '');
        $bachilleratoId = (int) ($_POST['bachillerato_id'] ?? 0) ?: null;

        // Bachillerato solo aplica a EM; para otros ciclos lo ignoramos
        if ($ciclo !== 'Educación Media') {
            $bachilleratoId = null;
        }

        $datos = [
            'nombre'                       => trim($_POST['nombre']   ?? ''),
            'ciclo'                        => $ciclo,
            'especialidad_id'              => $bachilleratoId,
            'porcentaje_umbral_aprobacion' => (float) ($_POST['umbral'] ?? 70),
        ];

        if ($datos['nombre'] === '' || $datos['ciclo'] === '') {
            return ['_error' => 'Nombre y ciclo son obligatorios.'];
        }
        if ($datos['porcentaje_umbral_aprobacion'] < 1 || $datos['porcentaje_umbral_aprobacion'] > 100) {
            return ['_error' => 'El umbral debe estar entre 1 y 100.'];
        }
        return $datos;
    }
}
