<?php

class Configuracion extends ModeloBase
{
    public function obtenerTodas(): array
    {
        $filas = $this->db->query('SELECT clave, valor FROM configuracion')->fetchAll();
        $result = [];
        foreach ($filas as $f) {
            $result[$f['clave']] = $f['valor'];
        }
        return $result;
    }

    public function obtener(string $clave): ?string
    {
        $stmt = $this->db->prepare('SELECT valor FROM configuracion WHERE clave = ? LIMIT 1');
        $stmt->execute([$clave]);
        $r = $stmt->fetch();
        return $r ? $r['valor'] : null;
    }

    public function guardarMultiple(array $datos): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO configuracion (clave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
        );
        foreach ($datos as $clave => $valor) {
            $stmt->execute([$clave, $valor]);
        }
    }
}
