<?php
class ControladorAdmin extends ControladorBase
{
    public function verComo(): void
    {
        $this->requireAuth();
        if (!in_array('gestionar_roles', $_SESSION['permisos'] ?? [])) {
            header('Location: /inicio'); exit;
        }
        $rolId = (int)($_GET['rol_id'] ?? 0);
        if (!$rolId) { header('Location: /inicio'); exit; }

        $modeloRol = new Rol();
        $rol = $modeloRol->buscarPorId($rolId);
        if (!$rol) { header('Location: /inicio'); exit; }

        $modeloProfesor = new Profesor();
        $profSim = $modeloProfesor->primeroPorRol($rolId);

        $_SESSION['ver_como'] = [
            'rol_id'      => $rolId,
            'rol_nombre'  => $rol['nombre'],
            'permisos'    => $modeloRol->clavesPermisoPorRolId($rolId),
            'profesor_id' => $profSim ? (int)$profSim['id'] : null,
            'prof_nombre' => $profSim ? trim($profSim['nombre'] . ' ' . $profSim['apellido']) : null,
        ];

        header('Location: /inicio'); exit;
    }

    public function salirVerComo(): void
    {
        if (!empty($_SESSION['profesor_id'])) {
            unset($_SESSION['ver_como']);
        }
        header('Location: /inicio'); exit;
    }
}
