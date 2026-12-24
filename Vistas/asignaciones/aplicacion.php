<?php
$titulo = 'Importar puntajes de ' . $appNombre;
$css = <<<'CSS'
.tabla-import { width:100%; border-collapse:collapse; font-size:.85rem; }
.tabla-import th { background:#f8fafc; font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:var(--texto-3); font-weight:600; padding:.5rem .75rem; border-bottom:2px solid var(--borde); text-align:left; }
.tabla-import td { padding:.4rem .75rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.tabla-import tr.vinculada td { opacity:.55; }
.sel-tipo { font-size:.82rem; padding:.25rem .4rem; border:1px solid var(--borde); border-radius:var(--radio); background:#fff; }
.info-match { font-size:.82rem; color:var(--texto-3); margin-bottom:.75rem; padding:.5rem .75rem; background:#f8fafc; border-radius:var(--radio); border-left:3px solid var(--primario); }
.aviso-edumeg { font-size:.84rem; margin-bottom:1rem; padding:.6rem .85rem; border-radius:var(--radio); background:#fef3c7; color:#78350f; border:1px solid #fcd34d; }
.modulo-fila td { background:#f8fafc; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--texto-3); }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
<?php
$backUrl = "/asignaciones/ver?id={$mcId}&tab=" . urlencode($tab) . "&anio_id={$anioId}";
?>

<div class="pagina-header" style="margin-bottom:1.25rem">
    <div>
        <h2>Importar puntajes de <?= $appNombre ?></h2>
        <p style="color:var(--texto-3);font-size:.875rem;margin:.15rem 0 0">
            <?= htmlspecialchars($asignacion['materia_nombre']) ?> ·
            <?= htmlspecialchars($asignacion['grado_nombre'] ?? '') ?>
            <?= htmlspecialchars($asignacion['seccion'] ?? '') ?> ·
            <?= htmlspecialchars($etapaNombre) ?>
        </p>
    </div>
    <a href="<?= htmlspecialchars($backUrl) ?>" class="gapi-btn-secundario" style="font-size:.83rem">← Volver</a>
</div>

<?php if (!$cliente): ?>
<div class="card" style="max-width:600px">
    <h3 style="margin-top:0;font-size:1rem">Falta conectar GAPI con <?= $appNombre ?></h3>
    <ol style="color:var(--texto-2);font-size:.86rem;line-height:1.65;padding-left:1.2rem;margin:.4rem 0 0">
        <li>Entrá con tu cuenta de administración a <strong><?= $app === 'empresario' ? 'Empresario → Administración' : 'JuegoOffice → panel → Configuración' ?></strong> y buscá <strong>Conexión con GAPI</strong>.</li>
        <li>Creá la clave y copiá la <strong>Dirección</strong> y la <strong>Clave</strong>.</li>
        <li>Pegalas en <?= $puedeConfig ? '<a href="/sistema/datos">Sistema → Datos del sistema</a>' : '<strong>Sistema → Datos del sistema</strong> (lo hace quien administra GAPI)' ?>.</li>
    </ol>
</div>

<?php elseif ($errorApp): ?>
<div class="aviso-edumeg"><?= htmlspecialchars($errorApp) ?></div>
<?php if ($puedeConfig): ?><p style="font-size:.85rem"><a href="/sistema/datos">Revisar la dirección y la clave</a></p><?php endif; ?>

<?php else: ?>
<div class="card" style="max-width:600px;margin-bottom:1rem">
    <form method="GET" action="/asignaciones/aplicacion">
        <input type="hidden" name="app"      value="<?= $app ?>">
        <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
        <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <input type="hidden" name="tab"      value="<?= htmlspecialchars($tab) ?>">
        <div class="campo" style="margin:0">
            <label for="sel-curso">Curso de <?= $appNombre ?></label>
            <select id="sel-curso" name="curso" onchange="this.form.submit()">
                <option value="">— Elegí el curso —</option>
                <?php foreach ($cursos as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $cursoApp ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if ($datos): ?>
<div class="info-match">
    Cada actividad elegida será una tarea de esta etapa. El puntaje se lleva a los puntos que indiques
    (por ejemplo, 150 de 200 en una tarea de 10 puntos son 8) y se redondea al entero más cercano.
    Los alumnos se reconocen por el correo; quien todavía no jugó queda sin puntaje.
</div>
<?php if ($sinCoincidir): ?>
<div class="aviso-edumeg">
    <strong><?= count($sinCoincidir) ?></strong> alumno(s) de GAPI no tienen un correo que coincida con <?= $appNombre ?> y quedarán sin puntaje:
    <?= htmlspecialchars(implode(', ', $sinCoincidir)) ?>.
</div>
<?php endif; ?>

<?php if (empty($datos['indicators'])): ?>
<p style="color:var(--texto-3)">Este curso todavía no tiene actividades con puntaje en <?= $appNombre ?>.</p>
<?php else: ?>
<form method="POST" action="/asignaciones/aplicacion-importar">
    <input type="hidden" name="app"      value="<?= $app ?>">
    <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
    <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
    <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
    <input type="hidden" name="tab"      value="<?= htmlspecialchars($tab) ?>">
    <input type="hidden" name="curso"    value="<?= $cursoApp ?>">

    <div class="card" style="padding:0;overflow-x:auto;margin-bottom:1rem">
    <table class="tabla-import">
        <thead>
            <tr>
                <th style="width:36px"></th>
                <th>Actividad de <?= $appNombre ?></th>
                <th style="width:110px">Máx. allá</th>
                <th style="width:120px">Puntos en GAPI</th>
                <th style="width:150px">Tipo (CP/CI/CD)</th>
            </tr>
        </thead>
        <tbody>
        <?php $moduloActual = null; foreach ($datos['indicators'] as $ind):
            $idInd  = (string)$ind['id'];
            $nombre = (string)$ind['name'];
            $ya     = isset($importadas[ClienteAplicacion::idExterno($app, $cursoApp, $idInd)]);
            $maxApp = (int)$ind['maximum'];
            $modulo = (string)($ind['module'] ?? '');
            if ($modulo !== $moduloActual): $moduloActual = $modulo; ?>
            <tr class="modulo-fila"><td colspan="5"><?= htmlspecialchars($modulo !== '' ? $modulo : 'Otras actividades') ?></td></tr>
            <?php endif; ?>
            <tr class="<?= $ya ? 'vinculada' : '' ?>">
                <td><input type="checkbox" name="incluir[]" value="<?= htmlspecialchars($idInd) ?>" <?= $ya ? 'disabled' : '' ?>
                           aria-label="Importar <?= htmlspecialchars($nombre) ?>"></td>
                <td style="font-size:.84rem">
                    <?= htmlspecialchars($nombre) ?>
                    <?php if ($ya): ?><small style="color:var(--texto-3)"> · ya importada</small><?php endif; ?>
                    <?php if (!empty($ind['detail'])): ?><br><small style="color:var(--texto-3)"><?= htmlspecialchars($ind['detail']) ?></small><?php endif; ?>
                </td>
                <td style="text-align:center"><?= $maxApp ?></td>
                <td><input type="number" name="maximo[<?= htmlspecialchars($idInd) ?>]" value="<?= $maxApp <= 20 ? $maxApp : 10 ?>" min="1" max="999"
                           style="width:80px" class="sel-tipo" <?= $ya ? 'disabled' : '' ?> aria-label="Puntos en GAPI de <?= htmlspecialchars($nombre) ?>"></td>
                <td>
                    <select name="tipo[<?= htmlspecialchars($idInd) ?>]" class="sel-tipo" <?= $ya ? 'disabled' : '' ?>>
                        <option value="CP" selected>CP</option>
                        <option value="CI">CI</option>
                        <option value="CD">CD</option>
                        <option value="">— Sin tipo (auxiliar)</option>
                    </select>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div style="display:flex;gap:.75rem;justify-content:flex-end">
        <a href="<?= htmlspecialchars($backUrl) ?>" class="gapi-btn-secundario">Cancelar</a>
        <button type="submit" class="gapi-btn-primario">Importar puntajes</button>
    </div>
</form>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
