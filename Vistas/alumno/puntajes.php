<?php
/** Puntos del alumno. No mostrar acá notas, escalas ni colores que indiquen si aprueba. */
$num = fn(float $n): string => $n == floor($n) ? (string)(int)$n : number_format($n, 1, ',', '');
$conTrabajos = array_filter($materias, fn($m) => !empty($m['etapas'][$etapa]['trabajos']));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis puntajes — GAPI</title>
    <link rel="stylesheet" href="/css/gapi.css">
    <link rel="stylesheet" href="/css/alumno.css">
</head>
<body class="portal-alumno">
<header class="pa-barra">
    <div class="pa-ancho">
        <span class="pa-marca">GAPI</span>
        <a href="/alumno/salir" class="gapi-btn-secundario">Salir</a>
    </div>
</header>
<main class="pa-ancho">
    <div class="pa-encabezado">
        <div>
            <h1>Mis puntajes</h1>
            <p><?= htmlspecialchars($nombre) ?> · <?= htmlspecialchars($curso) ?></p>
        </div>
        <nav class="etapa-btns" aria-label="Etapa">
            <?php foreach ([1 => '1ra Etapa', 2 => '2da Etapa'] as $n => $texto): ?>
            <a href="/alumno?etapa=<?= $n ?>" class="etapa-btn<?= $n === $etapa ? ' activo' : '' ?>"<?= $n === $etapa ? ' aria-current="page"' : '' ?>><?= $texto ?></a>
            <?php endforeach; ?>
        </nav>
    </div>

    <?php if (!$conTrabajos): ?>
    <p class="pa-vacio">Todavía no hay puntajes cargados en esta etapa.</p>
    <?php endif; ?>

    <?php foreach ($conTrabajos as $m): $e = $m['etapas'][$etapa]; $cant = count($e['trabajos']); ?>
    <details class="pa-materia"<?= count($conTrabajos) <= 2 ? ' open' : '' ?>>
        <summary>
            <span class="pa-nombre"><?= htmlspecialchars($m['materia']) ?></span>
            <span class="pa-total"><b><?= $e['total'] === null ? '–' : $num($e['total']) ?></b> de <?= $num($e['maximo']) ?> puntos</span>
            <span class="pa-cantidad"><?= $e['cargados'] ?> de <?= $cant ?> <?= $cant === 1 ? 'trabajo' : 'trabajos' ?> con puntaje</span>
        </summary>
        <ul>
            <?php foreach ($e['trabajos'] as $t): ?>
            <li>
                <span class="pa-trabajo">
                    <?= htmlspecialchars($t['nombre']) ?>
                    <?php if ($t['fecha'] || !$t['suma']): ?>
                    <small><?= implode(' · ', array_filter([
                        $t['fecha'] ? date('d/m', strtotime($t['fecha'])) : '',
                        $t['suma'] ? '' : 'No suma al total',
                    ])) ?></small>
                    <?php endif; ?>
                </span>
                <span class="pa-puntos">
                    <?php if ($t['puntos'] === null): ?>
                    <span class="pa-sin">Sin puntaje</span>
                    <?php elseif ($t['maximo'] > 0): ?>
                    <b><?= $num($t['puntos']) ?></b> / <?= $num($t['maximo']) ?>
                    <?php else: ?>
                    <b>+<?= $num($t['puntos']) ?></b> extra
                    <?php endif; ?>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>
    </details>
    <?php endforeach; ?>
</main>
</body>
</html>
