<?php
/**
 * Cabecera común de todas las vistas con menú lateral.
 * Abre <html>, <head>, <body>, incluye el menú y abre <main class="contenedor">.
 * La vista debe cerrar con:  require __DIR__ . '/../layouts/pie.php';
 *
 * Variables opcionales que la vista puede definir ANTES de incluir este archivo:
 *   $titulo   string  Título de la pestaña (se le agrega " — GAPI").
 *   $css       string  CSS propio de la vista; se inserta dentro de un <style>.
 *   $mainClase string  Clase(s) extra para <main class="contenedor …">, p.ej. 'res-wrap'.
 *   $mainAttr  string  Atributos extra para <main>, p.ej. 'style="max-width:520px"'.
 *
 * Nota: las etiquetas PWA (manifest, service worker) y el token CSRF de los
 * formularios se inyectan automáticamente desde config/rutas.php.
 */
$titulo    = $titulo    ?? 'GAPI';
$css       = $css       ?? '';
$mainClase = $mainClase ?? '';
$mainAttr  = $mainAttr  ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $titulo ?> — GAPI</title>
<link rel="stylesheet" href="/css/gapi.css">
<script src="/js/gapi.js"></script>
<?php if ($css !== ''): ?>
<style>
<?= $css ?>
</style>
<?php endif; ?>
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>
<div class="layout-right">
<main class="contenedor<?= $mainClase !== '' ? ' ' . $mainClase : '' ?>"<?= $mainAttr !== '' ? ' ' . $mainAttr : '' ?>>
