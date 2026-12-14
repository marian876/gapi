<?php
$titulo = 'Cerrar el año';
$mainAttr = 'style="max-width:760px"';
require __DIR__ . '/../layouts/cabecera.php';
$h = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$tam = static fn(int $b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : max(1, (int)round($b / 1024)) . ' KB';
$acciones = ['pasa' => 'Pasan a', 'egresa' => 'Egresan (no pasan al año nuevo)', 'sin_destino' => 'No hay curso siguiente con esa sección: no pasan'];
$sinDestino = count(array_filter($plan['cursos'], fn($c) => $c['accion'] === 'sin_destino' && $c['alumnos'] > 0));
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Cerrar <?= (int)$plan['anio'] ?> y empezar <?= (int)$plan['nuevo'] ?></h2>
        <a href="/cursos" class="gapi-btn-secundario">Volver</a>
    </div>
    <p style="color:var(--texto-2);font-size:.9rem;margin-bottom:1rem">
        No se borra nada: <?= (int)$plan['anio'] ?> queda completo (notas, etapas, anecdotario, aplazados) y se consulta eligiendo ese año.
        <?= $plan['copiaCursos'] ? 'El año nuevo se arma con los mismos cursos y asignaciones de docentes.' : 'Se usan los cursos que ya creaste en ' . (int)$plan['nuevo'] . '.' ?>
    </p>

    <div class="card" style="margin-bottom:1rem">
        <h3>1. Respaldo</h3>
        <p style="font-size:.875rem">Un ZIP con toda la base y la carpeta de archivos subidos. Guardalo en tu computadora.</p>
        <?php if ($respaldo): ?>
        <p style="font-size:.875rem">Respaldo del <?= $h($respaldo['fecha']) ?> (<?= $tam((int)$respaldo['tamano']) ?>).
            <?= $descargado ? '<strong style="color:#047857">✓ Descargado.</strong> Revisá que el archivo esté en tu computadora.' : '' ?></p>
        <?php endif; ?>
        <div style="display:flex;gap:.75rem;flex-wrap:wrap">
            <form method="POST" action="/cursos/anio/respaldo">
                <button type="submit" class="<?= $respaldo ? 'gapi-btn-secundario' : 'gapi-btn-primario' ?>"><?= $respaldo ? 'Armarlo de nuevo' : 'Armar el respaldo' ?></button>
            </form>
            <?php if ($respaldo): ?><a href="/cursos/anio/respaldo" class="gapi-btn-primario" id="descargarRespaldo">Descargar respaldo</a><?php endif; ?>
        </div>
    </div>

    <div class="card" style="margin-bottom:1rem">
        <h3>2. Paso de grado</h3>
        <p style="font-size:.875rem">Los alumnos se cargan de nuevo en el grado siguiente de <?= (int)$plan['nuevo'] ?>, con la misma sección y especialidad.</p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead><tr><th>Curso en <?= (int)$plan['anio'] ?></th><th>Alumnos</th><th>En <?= (int)$plan['nuevo'] ?></th></tr></thead>
                <tbody>
                <?php foreach ($plan['cursos'] as $c): ?>
                    <tr>
                        <td><?= $h($c['nombre']) ?></td>
                        <td><?= (int)$c['alumnos'] ?></td>
                        <td<?= $c['accion'] === 'sin_destino' ? ' style="color:#b45309"' : '' ?>><?= $h($acciones[$c['accion']]) ?><?= $c['accion'] === 'pasa' ? ' <strong>' . $h($c['destino']) . '</strong>' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$plan['cursos']): ?><tr><td colspan="3">No hay cursos en <?= (int)$plan['anio'] ?>.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($sinDestino): ?><p style="color:#b45309;font-size:.875rem">Hay <?= $sinDestino ?> curso(s) con alumnos que no van a pasar de grado.</p><?php endif; ?>
    </div>

    <div class="card" id="pasoCerrar"<?= $descargado ? '' : ' style="opacity:.55"' ?>>
        <h3>3. Cerrar el año</h3>
        <p style="font-size:.875rem"><?= (int)$plan['nuevo'] ?> queda como año activo: las planillas y las notas que llegan de EduMeg pasan a ser las del año nuevo.</p>
        <p style="font-size:.875rem" id="avisoDescarga"<?= $descargado ? ' hidden' : '' ?>>Primero descargá el respaldo.</p>
        <form method="POST" action="/cursos/anio/cerrar" onsubmit="return confirm('¿Cerrar <?= (int)$plan['anio'] ?> y empezar <?= (int)$plan['nuevo'] ?>?')"
              style="display:flex;gap:.75rem;align-items:flex-end;flex-wrap:wrap">
            <label style="display:flex;gap:.5rem;align-items:center;font-weight:normal;width:100%">
                <input type="checkbox" name="respaldo_guardado" value="1" required data-paso <?= $descargado ? '' : 'disabled' ?>>
                Ya guardé el respaldo en mi computadora
            </label>
            <div class="campo" style="margin:0">
                <label>Para confirmar, escribí <strong><?= (int)$plan['nuevo'] ?></strong></label>
                <input type="text" name="confirmacion" inputmode="numeric" autocomplete="off" required pattern="<?= (int)$plan['nuevo'] ?>" data-paso <?= $descargado ? '' : 'disabled' ?>>
            </div>
            <button type="submit" class="gapi-btn-primario" data-paso <?= $descargado ? '' : 'disabled' ?>>Cerrar <?= (int)$plan['anio'] ?></button>
        </form>
    </div>
<script>
// Al tocar «Descargar respaldo» se habilita el último paso sin tener que recargar la página.
document.getElementById('descargarRespaldo')?.addEventListener('click', function () {
    setTimeout(function () {
        document.querySelectorAll('[data-paso]').forEach(function (el) { el.disabled = false; });
        document.getElementById('pasoCerrar').style.opacity = '';
        document.getElementById('avisoDescarga').hidden = true;
    }, 1500);
});
</script>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
