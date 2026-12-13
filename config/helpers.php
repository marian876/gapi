<?php

/**
 * Devuelve el nombre corto de una sección: "1A BATAN", "9B", "3A", etc.
 * En lugar del formato largo "1° Curso — BATAN A".
 */
function seccionCorta(string $gradoNombre, string $seccion, ?string $especialidad): string
{
    preg_match('/\d+/', $gradoNombre, $m);
    $n = $m[0] ?? '';
    return $n . $seccion . ($especialidad ? ' ' . $especialidad : '');
}
