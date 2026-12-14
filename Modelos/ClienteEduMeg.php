<?php

/**
 * Lee calificaciones de EduMeg (solo lectura). La dirección y la clave se copian desde EduMeg
 * (menú del perfil → 🔗 GAPI) y se guardan en Sistema → Datos del sistema.
 *
 * Las tareas vinculadas llevan tarea_externa_id = "edumeg:{curso de EduMeg}:{indicador}".
 */
class ClienteEduMeg
{
    public const PREFIJO = 'edumeg:';

    public function __construct(private string $url, private string $clave) {}

    public static function desdeConfiguracion(): ?self
    {
        $config = new Configuracion();
        $url    = trim((string)$config->obtener('edumeg_url'));
        $clave  = trim((string)$config->obtener('edumeg_clave'));
        return ($url !== '' && $clave !== '') ? new self($url, $clave) : null;
    }

    /** @return list<array{id:int,name:string}> */
    public function cursos(): array
    {
        return $this->pedir(['action' => 'courses'])['courses'] ?? [];
    }

    /** Indicadores del cuadro del curso y puntos por alumno (clave: correo en minúsculas). */
    public function notas(int $cursoId): array
    {
        return $this->pedir(['action' => 'grades', 'course' => $cursoId]);
    }

    /** GAPI guarda puntos enteros; nunca convertir silenciosamente un decimal. */
    public static function puntajeEntero(mixed $valor): ?int
    {
        if (is_bool($valor) || !is_numeric($valor)) return null;
        $numero = (float)$valor;
        if (!is_finite($numero) || $numero < 0 || $numero > 4294967295 || abs($numero - round($numero)) > 0.00000001) return null;
        return (int)round($numero);
    }

    /** Indicador de puntos extra: no tiene máximo propio, así suma al total sin cambiar la escala. */
    public static function esExtra(array $indicador): bool
    {
        return !empty($indicador['extra']) || ($indicador['kind'] ?? '') === 'extra';
    }

    /** Prepara los cambios sin confundir cero, ausencia de corrección y correos no encontrados. */
    public static function prepararPuntajes(array $estudiantes, array $alumnos, string $indicador, ?int $maximo = null): array
    {
        $porCorreo = []; $repetidosEduMeg = []; $cantidadGapi = [];
        foreach ($estudiantes as $estudiante) {
            $correo = strtolower(trim((string)($estudiante['email'] ?? '')));
            if ($correo !== '') {
                if (array_key_exists($correo, $porCorreo)) $repetidosEduMeg[$correo] = true;
                $porCorreo[$correo] = $estudiante['scores'] ?? [];
            }
        }
        foreach ($alumnos as $alumno) {
            $correo = strtolower(trim((string)($alumno['email'] ?? '')));
            if ($correo !== '') $cantidadGapi[$correo] = ($cantidadGapi[$correo] ?? 0) + 1;
        }
        $actualizaciones = []; $incompatibles = []; $sinCoincidir = []; $sinIndicador = []; $correoRepetido = [];
        foreach ($alumnos as $alumno) {
            $id = (int)($alumno['id'] ?? 0);
            if ($id <= 0) continue;
            $nombre = (string)($alumno['nombre_completo'] ?? ('Alumno ' . $id));
            $correo = strtolower(trim((string)($alumno['email'] ?? '')));
            if ($correo !== '' && (($cantidadGapi[$correo] ?? 0)>1 || isset($repetidosEduMeg[$correo]))) { $correoRepetido[$id] = $nombre; continue; }
            if ($correo === '' || !array_key_exists($correo, $porCorreo)) { $sinCoincidir[$id] = $nombre; continue; }
            $scores = $porCorreo[$correo];
            if (!is_array($scores) || !array_key_exists($indicador, $scores)) { $sinIndicador[$id] = $nombre; continue; }
            $valor = $scores[$indicador];
            if ($valor === null) { $actualizaciones[$id] = null; continue; }
            $puntos = self::puntajeEntero($valor);
            if ($puntos === null || ($maximo !== null && $puntos > $maximo)) { $incompatibles[$id] = $nombre; continue; }
            $actualizaciones[$id] = $puntos;
        }
        return compact('actualizaciones', 'incompatibles', 'sinCoincidir', 'sinIndicador', 'correoRepetido');
    }

    public static function idExterno(int $cursoEduMeg, string $indicador): string
    {
        return self::PREFIJO . $cursoEduMeg . ':' . $indicador;
    }

    /** @return array{curso:int,indicador:string}|null */
    public static function leerIdExterno(?string $id): ?array
    {
        if ($id === null || !str_starts_with($id, self::PREFIJO)) return null;
        $partes = explode(':', $id, 3);
        if (count($partes) !== 3 || (int)$partes[1] <= 0 || $partes[2] === '') return null;
        return ['curso' => (int)$partes[1], 'indicador' => $partes[2]];
    }

    private function pedir(array $consulta): array
    {
        $ch = curl_init($this->url . (str_contains($this->url, '?') ? '&' : '?') . http_build_query($consulta));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['X-EduMeg-Key: ' . $this->clave, 'Accept: application/json'],
        ]);
        $cuerpo = curl_exec($ch);
        $estado = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        if ($cuerpo === false) {
            throw new RuntimeException('No se pudo conectar con EduMeg' . ($error ? " ({$error})" : '') . '.');
        }
        $datos = json_decode((string)$cuerpo, true);
        if (!is_array($datos)) {
            throw new RuntimeException("EduMeg respondió algo inesperado (código {$estado}). Revisá la dirección en Datos del sistema.");
        }
        if (empty($datos['ok'])) {
            throw new RuntimeException('EduMeg: ' . ($datos['error'] ?? "error {$estado}"));
        }
        return $datos;
    }
}
