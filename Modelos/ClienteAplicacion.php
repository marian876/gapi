<?php

/**
 * Lee puntajes de Empresario y JuegoOffice (solo lectura, con la misma respuesta que EduMeg).
 * La dirección y la clave se copian desde el panel de cada aplicación y se guardan en
 * Sistema → Datos del sistema.
 *
 * Las tareas importadas llevan tarea_externa_id = "{aplicación}:{curso allá}:{actividad}".
 * A diferencia de EduMeg, se actualizan solo al tocar «Importar puntajes», no al abrir la planilla.
 */
class ClienteAplicacion
{
    public const APLICACIONES = ['empresario' => 'Empresario', 'juegooffice' => 'JuegoOffice'];

    public function __construct(private string $app, private string $url, private string $clave) {}

    public static function desdeConfiguracion(string $app): ?self
    {
        if (!isset(self::APLICACIONES[$app])) return null;
        $config = new Configuracion();
        $url    = trim((string)$config->obtener($app . '_url'));
        $clave  = trim((string)$config->obtener($app . '_clave'));
        return ($url !== '' && $clave !== '') ? new self($app, $url, $clave) : null;
    }

    /** @return list<array{id:int,name:string}> */
    public function cursos(): array
    {
        return (array)($this->pedir(['action' => 'courses'])['courses'] ?? []);
    }

    /** Actividades del curso y puntaje de cada alumno (se reconocen por correo). */
    public function notas(int $cursoId): array
    {
        return $this->pedir(['action' => 'grades', 'course' => $cursoId]) + ['indicators' => [], 'students' => []];
    }

    public static function idExterno(string $app, int $curso, string $actividad): string
    {
        return $app . ':' . $curso . ':' . $actividad;
    }

    /** @return array{app:string,curso:int,indicador:string}|null null también para las tareas de EduMeg */
    public static function leerIdExterno(?string $id): ?array
    {
        $partes = explode(':', (string)$id, 3);
        if (count($partes) !== 3 || !isset(self::APLICACIONES[$partes[0]]) || (int)$partes[1] <= 0 || $partes[2] === '') return null;
        return ['app' => $partes[0], 'curso' => (int)$partes[1], 'indicador' => $partes[2]];
    }

    /** Lleva un puntaje de la aplicación a los puntos de la tarea (regla de tres, al entero más cercano). */
    public static function escalar(mixed $puntos, mixed $maximoApp, int $maximoTarea): ?int
    {
        if (is_bool($puntos) || !is_numeric($puntos) || !is_numeric($maximoApp) || (float)$maximoApp <= 0) return null;
        $proporcion = max(0.0, min(1.0, (float)$puntos / (float)$maximoApp));
        return (int)round($proporcion * $maximoTarea);
    }

    /** Pasa todos los puntajes de una actividad a la escala de la tarea; sin puntaje queda null. */
    public static function escalarEstudiantes(array $estudiantes, string $actividad, mixed $maximoApp, int $maximoTarea): array
    {
        foreach ($estudiantes as &$e) {
            if (isset($e['scores'][$actividad])) {
                $e['scores'][$actividad] = self::escalar($e['scores'][$actividad], $maximoApp, $maximoTarea);
            }
        }
        unset($e);
        return $estudiantes;
    }

    private function pedir(array $consulta): array
    {
        $nombre = self::APLICACIONES[$this->app];
        $ch = curl_init($this->url . (str_contains($this->url, '?') ? '&' : '?') . http_build_query($consulta));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['X-Gapi-Key: ' . $this->clave, 'Accept: application/json'],
        ]);
        $cuerpo = curl_exec($ch);
        $estado = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        if ($cuerpo === false) {
            throw new RuntimeException("No se pudo conectar con {$nombre}" . ($error ? " ({$error})" : '') . '.');
        }
        $datos = json_decode((string)$cuerpo, true);
        if (!is_array($datos)) {
            throw new RuntimeException("{$nombre} respondió algo inesperado (código {$estado}). Revisá la dirección en Datos del sistema.");
        }
        if (empty($datos['ok'])) {
            throw new RuntimeException("{$nombre}: " . ($datos['error'] ?? "error {$estado}"));
        }
        return $datos;
    }
}
