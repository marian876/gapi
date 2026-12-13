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
