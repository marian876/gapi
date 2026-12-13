<?php

class ControladorColegio extends ControladorBase
{
    private Configuracion $modelo;

    public function __construct()
    {
        $this->modelo = new Configuracion();
    }

    public function datosForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $config = $this->modelo->obtenerTodas();
        $flash  = $this->getFlash();
        require __DIR__ . '/../Vistas/colegio/datos.php';
    }

    public function datosGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $datos = [
            'colegio_nombre'       => trim($_POST['nombre']        ?? ''),
            'colegio_direccion'    => trim($_POST['direccion']      ?? ''),
            'colegio_dominios'     => trim($_POST['dominios']       ?? ''),
            'colegio_web'          => trim($_POST['web']            ?? ''),
            'colegio_facebook'     => trim($_POST['facebook']       ?? ''),
            'colegio_instagram'    => trim($_POST['instagram']      ?? ''),
            'colegio_otras_redes'  => trim($_POST['otras_redes']    ?? ''),
            'colegio_otros_sitios' => trim($_POST['otros_sitios']   ?? ''),
        ];

        // Manejo del logo
        if (!empty($_FILES['logo']['name'])) {
            $ext      = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg', 'jpeg', 'png', 'svg', 'webp'];
            if (!in_array($ext, $permitidos)) {
                $this->flash('error', 'Formato de logo no permitido. Usá JPG, PNG, SVG o WebP.');
                $this->redirigir('/colegio/datos');
            }

            // Validar MIME real del archivo (no el nombre)
            $mimePermitidos = ['image/jpeg', 'image/png', 'image/svg+xml', 'image/webp'];
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeReal = $finfo->file($_FILES['logo']['tmp_name']);
            if (!in_array($mimeReal, $mimePermitidos)) {
                $this->flash('error', 'El archivo no es una imagen válida.');
                $this->redirigir('/colegio/datos');
            }
            $dir = dirname(__DIR__) . '/img/colegio/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $nombreArchivo = 'logo.' . $ext;
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $dir . $nombreArchivo)) {
                $datos['colegio_logo'] = '/img/colegio/' . $nombreArchivo;
            }
        }

        $this->modelo->guardarMultiple($datos);
        $this->flash('exito', 'Datos del colegio guardados correctamente.');
        $this->redirigir('/colegio/datos');
    }
}
