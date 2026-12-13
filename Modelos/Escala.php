<?php

class Escala extends ModeloBase
{
    /** Calcula los umbrales de notas 1-5 replicando la fórmula del Excel.
     *  ROUND(max×0.7) para umbral nota 2, luego TRUNC+MOD para distribuir el resto. */
    public static function calcularUmbrales(int $max): array
    {
        $u2       = intdiv($max * 7 + 5, 10);    // ROUND(max×0.7) con aritmética entera — evita errores de punto flotante
        $restante = $max - $u2 + 1;             // rango disponible para notas 2-5
        $base     = intdiv($restante, 4);        // TRUNC
        $rem      = $restante % 4;               // MOD — distribuye el excedente

        // Último valor de cada banda (celdas AN10-AN13 del Excel)
        $fin2 = ($u2 - 1) + $base + ($rem >= 3 ? 1 : 0);
        $fin3 = $fin2      + $base + ($rem >= 1 ? 1 : 0);
        $fin4 = $fin3      + $base + ($rem >= 2 ? 1 : 0);

        return [
            'max' => $max,
            'u2'  => $u2,        // mínimo para nota 2
            'u3'  => $fin2 + 1,  // mínimo para nota 3
            'u4'  => $fin3 + 1,  // mínimo para nota 4
            'u5'  => $fin4 + 1,  // mínimo para nota 5
        ];
    }

    /** Devuelve la nota 1-5 según puntos obtenidos vs máximo posible. */
    public static function calcularNota(int $puntos, int $max): int
    {
        if ($max <= 0) return 1;
        $u = self::calcularUmbrales($max);
        if ($puntos >= $u['u5']) return 5;
        if ($puntos >= $u['u4']) return 4;
        if ($puntos >= $u['u3']) return 3;
        if ($puntos >= $u['u2']) return 2;
        return 1;
    }

    public function listar(): array
    {
        return $this->db->query(
            'SELECT id, nombre, puntos_max, umbral_2, umbral_3, umbral_4, umbral_5
             FROM escalas ORDER BY puntos_max DESC'
        )->fetchAll();
    }

    public function guardar(array $d): int
    {
        $u = self::calcularUmbrales((int) $d['puntos_max']);
        $stmt = $this->db->prepare(
            'INSERT INTO escalas (nombre, puntos_max, umbral_2, umbral_3, umbral_4, umbral_5)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$d['nombre'], $u['max'], $u['u2'], $u['u3'], $u['u4'], $u['u5']]);
        return (int) $this->db->lastInsertId();
    }

    public function eliminar(int $id): void
    {
        $this->db->prepare('DELETE FROM escalas WHERE id = ?')->execute([$id]);
    }
}
