<?php

class ControladorEscalas extends ControladorBase
{
    private Escala $modelo;

    public function __construct()
    {
        $this->modelo = new Escala();
    }

    public function lista(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $escalas = $this->modelo->listar();
        $flash   = $this->getFlash();

        $maxPreview = (int) ($_GET['max'] ?? 0);
        $preview    = $maxPreview > 0 ? Escala::calcularUmbrales($maxPreview) : null;

        require __DIR__ . '/../Vistas/escalas/lista.php';
    }

    public function guardar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $nombre = trim($_POST['nombre']     ?? '');
        $max    = (int) ($_POST['puntos_max'] ?? 0);

        if (!$nombre || $max <= 0) {
            $this->flash('error', 'Completá el nombre y los puntos máximos.');
            $this->redirigir('/escalas');
        }

        $this->modelo->guardar(['nombre' => $nombre, 'puntos_max' => $max]);
        $this->flash('exito', 'Escala guardada.');
        $this->redirigir('/escalas');
    }

    public function eliminar(): void
    {
        $this->requireCualquiera('gestionar_cursos', 'acceder_proceso');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id) $this->modelo->eliminar($id);
        $this->redirigir('/escalas');
    }
}
