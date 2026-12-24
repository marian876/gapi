<?php

/**
 * Ingreso de alumnos con su cuenta de EduMeg (pase de un solo uso, igual que Empresario SIL).
 * GAPI no guarda cuentas ni contraseñas de alumnos: manda al alumno a EduMeg y, a la vuelta,
 * canjea el código de servidor a servidor. Se configura en Sistema → Datos del sistema y,
 * sin esos datos, el ingreso de alumnos queda apagado.
 */
class AccesoAlumnoEduMeg
{
    private const PAGINA_INGRESO = '/sitio_acceso.php?sitio=gapi';
    private const API            = '/sitio_api.php?sitio=gapi';
    private const CABECERA_CLAVE = 'X-EduMeg-Site-Key';

    private string $base;

    public function __construct(string $url, private string $clave)
    {
        $this->base = rtrim(trim($url), '/');
        if (!self::direccionValida($this->base) || !self::codigoValido($this->clave)) {
            throw new DomainException('El ingreso de alumnos no está configurado.');
        }
    }

    public static function desdeConfiguracion(): ?self
    {
        $config = new Configuracion();
        try {
            return new self((string)$config->obtener('alumnos_edumeg_url'), trim((string)$config->obtener('alumnos_edumeg_clave')));
        } catch (DomainException $e) {
            return null;
        }
    }

    /** Solo https; se admite http local fuera de producción, para las pruebas. */
    public static function direccionValida(string $url): bool
    {
        if (preg_match('~^https://[a-z0-9.-]+(?::\d+)?(?:/[a-zA-Z0-9_/-]+)?$~D', $url)) return true;
        return APP_ENV !== 'produccion' && (bool)preg_match('~^http://(?:127\.0\.0\.1|localhost):\d+$~D', $url);
    }

    /** Clave, state y código comparten formato: 64 caracteres hexadecimales. */
    public static function codigoValido(string $valor): bool
    {
        return (bool)preg_match('/^[a-f0-9]{64}$/D', $valor);
    }

    public function urlIngreso(string $state): string
    {
        return $this->base . self::PAGINA_INGRESO . '&state=' . rawurlencode($state);
    }

    /** @return array{edumeg_id:int,correo:string,nombre:string} */
    public function canjear(string $codigo, string $state): array
    {
        $ch = curl_init($this->base . self::API . '&action=redeem');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['code' => $codigo, 'state' => $state]),
            CURLOPT_HTTPHEADER     => [self::CABECERA_CLAVE . ': ' . $this->clave, 'Accept: application/json'],
        ]);
        $cuerpo = curl_exec($ch);
        $estado = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $datos  = is_string($cuerpo) ? json_decode($cuerpo, true) : null;
        $correo = is_array($datos) ? trim((string)($datos['student']['email'] ?? '')) : '';
        $id     = is_array($datos) ? (int)($datos['student']['id'] ?? 0) : 0;
        if ($estado !== 200 || empty($datos['ok']) || $id <= 0 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('El acceso venció o ya fue utilizado. Volvé a ingresar.');
        }
        return ['edumeg_id' => $id, 'correo' => mb_strtolower($correo, 'UTF-8'), 'nombre' => trim((string)($datos['student']['name'] ?? ''))];
    }
}
