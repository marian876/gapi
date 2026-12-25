<?php

class ControladorSistema extends ControladorBase
{
    private Configuracion $modelo;

    public function __construct()
    {
        $this->modelo = new Configuracion();
    }

    public function datosForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_roles');

        $config = $this->modelo->obtenerTodas();
        $flash  = $this->getFlash();
        require __DIR__ . '/../Vistas/sistema/datos.php';
    }

    public function datosGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_roles');

        $datos = [
            'sistema_nombre'      => trim($_POST['nombre']      ?? ''),
            'sistema_descripcion' => trim($_POST['descripcion'] ?? ''),
        ];

        // Ingreso de alumnos: sin dirección queda apagado
        $alumnosUrl   = rtrim(trim($_POST['alumnos_edumeg_url'] ?? ''), '/');
        $alumnosClave = trim($_POST['alumnos_edumeg_clave'] ?? '');
        if (($alumnosUrl !== '' && !AccesoAlumnoEduMeg::direccionValida($alumnosUrl))
            || ($alumnosClave !== '' && !AccesoAlumnoEduMeg::codigoValido($alumnosClave))) {
            $this->flash('error', 'Revisá la dirección (https://…) y la clave del ingreso de alumnos.');
            $this->redirigir('/sistema/datos');
        }
        $datos['alumnos_edumeg_url'] = $alumnosUrl;
        if ($alumnosClave !== '' || $alumnosUrl === '') $datos['alumnos_edumeg_clave'] = $alumnosClave;

        // Conexión con EduMeg: la clave solo se reemplaza si se escribe una nueva
        $edumegUrl = trim($_POST['edumeg_url'] ?? '');
        if ($edumegUrl !== '' && !preg_match('~^https?://~i', $edumegUrl)) {
            $this->flash('error', 'La dirección de EduMeg debe empezar con https://');
            $this->redirigir('/sistema/datos');
        }
        $datos['edumeg_url'] = $edumegUrl;
        $edumegClave = trim($_POST['edumeg_clave'] ?? '');
        if ($edumegClave !== '' || $edumegUrl === '') $datos['edumeg_clave'] = $edumegClave;

        $dir = dirname(__DIR__) . '/img/sistema/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $imagenes = ['logo', 'icono', 'afiche'];
        // Extensión permitida => tipos MIME reales aceptados (se verifica el contenido, no solo el nombre)
        $permitidos = [
            'jpg'  => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
            'webp' => ['image/webp'], 'svg'  => ['image/svg+xml'],
            'ico'  => ['image/vnd.microsoft.icon', 'image/x-icon'],
        ];
        foreach ($imagenes as $campo) {
            if (!empty($_FILES[$campo]['name'])) {
                if (($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $this->flash('error', "No se pudo subir la imagen de $campo.");
                    $this->redirigir('/sistema/datos');
                }
                $ext      = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
                $mimeReal = (new \finfo(FILEINFO_MIME_TYPE))->file($_FILES[$campo]['tmp_name']) ?: '';
                if (!isset($permitidos[$ext]) || !in_array($mimeReal, $permitidos[$ext], true)) {
                    $this->flash('error', "Formato no permitido para $campo (el archivo no es una imagen $ext válida).");
                    $this->redirigir('/sistema/datos');
                }
                $archivo = $campo . '.' . $ext;
                if (move_uploaded_file($_FILES[$campo]['tmp_name'], $dir . $archivo)) {
                    $datos['sistema_' . $campo] = '/img/sistema/' . $archivo;
                }
            }
        }

        $this->modelo->guardarMultiple($datos);
        $this->flash('exito', 'Datos del sistema guardados correctamente.');
        $this->redirigir('/sistema/datos');
    }
}
