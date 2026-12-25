<?php

/**
 * Comprueba en EduMeg la cuenta con la que un alumno inicia sesión en GAPI (servidor a servidor).
 * GAPI no guarda cuentas ni contraseñas de alumnos. Se configura en Sistema → Datos del sistema y,
 * sin esos datos, el ingreso de alumnos queda apagado.
 */
class AccesoAlumnoEduMeg
{
    private const API            = '/sitio_api.php?sitio=gapi&action=login';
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

    /** La clave del sitio tiene 64 caracteres hexadecimales. */
    public static function codigoValido(string $valor): bool
    {
        return (bool)preg_match('/^[a-f0-9]{64}$/D', $valor);
    }

    /**
     * EduMeg frena los intentos repetidos por correo y por la IP del alumno.
     * @return array{edumeg_id:int,correo:string,nombre:string}
     * @throws DomainException con un mensaje para mostrar
     */
    public function comprobar(string $email, #[\SensitiveParameter] string $contrasena, string $ip): array
    {
        $ch = curl_init($this->base . self::API);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['email' => $email, 'password' => $contrasena, 'ip' => $ip]),
            CURLOPT_HTTPHEADER     => [self::CABECERA_CLAVE . ': ' . $this->clave, 'Accept: application/json'],
        ]);
        $cuerpo = curl_exec($ch);
        $estado = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $datos  = is_string($cuerpo) ? json_decode($cuerpo, true) : null;
        $datos  = is_array($datos) ? $datos : [];

        if ($estado === 401) throw new DomainException('Email o contraseña incorrectos.');
        if (in_array($estado, [409, 429], true) && is_string($datos['error'] ?? null)) throw new DomainException($datos['error']);

        $id     = (int)($datos['student']['id'] ?? 0);
        $correo = trim((string)($datos['student']['email'] ?? ''));
        if ($estado !== 200 || empty($datos['ok']) || $id <= 0 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            error_log("GAPI: no se pudo comprobar un ingreso en EduMeg (código {$estado}).");
            throw new DomainException('No se pudo ingresar en este momento. Probá de nuevo en unos minutos.');
        }
        return ['edumeg_id' => $id, 'correo' => mb_strtolower($correo, 'UTF-8'), 'nombre' => trim((string)($datos['student']['name'] ?? ''))];
    }
}
