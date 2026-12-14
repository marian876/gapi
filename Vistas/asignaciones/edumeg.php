<?php
$titulo = 'Vincular con EduMeg';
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
$backUrl = "/asignaciones/ver?id={$mcId}&tab={$tab}&anio_id={$anioId}";
$baseUrl = "/asignaciones/edumeg?mc_id={$mcId}&etapa_id={$etapaId}&anio_id={$anioId}&tab=" . urlencode($tab);
?>

<div class="pagina-header" style="margin-bottom:1.25rem">
    <div>
        <h2>Vincular con EduMeg</h2>
        <p style="color:var(--texto-3);font-size:.875rem;margin:.15rem 0 0">
            <?= htmlspecialchars($asignacion['materia_nombre']) ?> ·
            <?= htmlspecialchars($asignacion['grado_nombre'] ?? '') ?>
            <?= htmlspecialchars($asignacion['seccion'] ?? '') ?> ·
            <?= htmlspecialchars($etapaNombre) ?>
        </p>
    </div>
    <a href="<?= $backUrl ?>" class="gapi-btn-secundario" style="font-size:.83rem">← Volver</a>
</div>

<?php if (!$cliente): ?>
<div class="card" style="max-width:600px">
    <h3 style="margin-top:0;font-size:1rem">Falta conectar GAPI con EduMeg</h3>
    <ol style="color:var(--texto-2);font-size:.86rem;line-height:1.65;padding-left:1.2rem;margin:.4rem 0 0">
        <li>En EduMeg, como administradora, abrí el menú del perfil y tocá <strong>🔑</strong> en <strong>🔗 GAPI</strong>.</li>
        <li>Copiá la <strong>Dirección</strong> y la <strong>Clave</strong>.</li>
        <li>Pegalas en <?= $puedeConfig ? '<a href="/sistema/datos">Sistema → Datos del sistema</a>' : '<strong>Sistema → Datos del sistema</strong> (lo hace quien administra GAPI)' ?>.</li>
    </ol>
</div>

<?php elseif ($errorEduMeg): ?>
<div class="aviso-edumeg"><?= htmlspecialchars($errorEduMeg) ?></div>
<?php if ($puedeConfig): ?><p style="font-size:.85rem"><a href="/sistema/datos">Revisar la dirección y la clave</a></p><?php endif; ?>

<?php else: ?>
<div class="card" style="max-width:600px;margin-bottom:1rem">
    <form method="GET" action="/asignaciones/edumeg" style="display:flex;gap:.6rem;align-items:flex-end;flex-wrap:wrap">
        <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
        <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <input type="hidden" name="tab"      value="<?= htmlspecialchars($tab) ?>">
        <div class="campo" style="flex:1;margin:0">
            <label for="sel-curso">Curso de EduMeg</label>
            <select id="sel-curso" name="curso" onchange="this.form.submit()">
                <option value="">— Elegí el curso —</option>
                <?php foreach ($cursos as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $cursoEduMeg ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if ($datos): ?>
<div class="info-match">
    Cada indicador elegido será una tarea de esta etapa. Las notas vienen de EduMeg y se actualizan
    cada vez que abrís la planilla: para cambiar una nota, cambiala en EduMeg.
    Los alumnos se reconocen por el correo.
</div>
<?php if ($sinCoincidir): ?>
<div class="aviso-edumeg">
    <strong><?= count($sinCoincidir) ?></strong> alumno(s) de GAPI no tienen un correo que coincida con EduMeg y quedarán sin nota:
    <?= htmlspecialchars(implode(', ', $sinCoincidir)) ?>.
</div>
<?php endif; ?>

<?php if (empty($datos['indicators'])): ?>
<p style="color:var(--texto-3)">Este curso todavía no tiene un cuadro de calificaciones con puntos en EduMeg.</p>
<?php else: ?>
<form method="POST" action="/asignaciones/edumeg-vincular">
    <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
    <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
    <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
    <input type="hidden" name="tab"      value="<?= htmlspecialchars($tab) ?>">
    <input type="hidden" name="curso"    value="<?= $cursoEduMeg ?>">

    <div class="card" style="padding:0;overflow:hidden;margin-bottom:1rem">
    <table class="tabla-import">
        <thead>
            <tr>
                <th style="width:36px"></th>
                <th>Indicador de EduMeg</th>
                <th style="width:80px">Máx. pts.</th>
                <th style="width:150px">Tipo (CP/CI/CD)</th>
            </tr>
        </thead>
        <tbody>
        <?php $moduloActual = null; foreach ($datos['indicators'] as $ind):
            $idInd     = (string)$ind['id'];
            $vinculada = isset($vinculados[ClienteEduMeg::idExterno($cursoEduMeg, $idInd)]);
            $maximoEntero = ClienteEduMeg::puntajeEntero($ind['maximum'] ?? null);
            if ($ind['module'] !== $moduloActual): $moduloActual = $ind['module']; ?>
            <tr class="modulo-fila"><td colspan="4"><?= htmlspecialchars($moduloActual !== '' ? $moduloActual : 'Otras actividades') ?></td></tr>
            <?php endif; ?>
            <tr class="<?= $vinculada ? 'vinculada' : '' ?>">
                <td><input type="checkbox" name="incluir[]" value="<?= htmlspecialchars($idInd) ?>" <?= $vinculada || $maximoEntero === null ? 'disabled' : '' ?>
                           aria-label="Vincular <?= htmlspecialchars($ind['name']) ?>"></td>
                <td style="font-size:.84rem">
                    <?= htmlspecialchars($ind['name']) ?>
                    <?php if ($vinculada): ?><small style="color:var(--texto-3)"> · ya vinculado</small><?php endif; ?>
                    <?php if (ClienteEduMeg::esExtra($ind)): ?><small style="color:var(--texto-3)"> · fuera de la escala (p. ej. OMAPA)</small><?php endif; ?>
                    <?php if ($maximoEntero === null): ?><small style="color:#9a4e0a"> · GAPI admite solo puntos enteros</small><?php endif; ?>
                </td>
                <td style="text-align:center;font-weight:600"><?= ClienteEduMeg::esExtra($ind) ? '<span title="Fuera de la escala: suman al total, no al máximo">Extra</span>' : htmlspecialchars(rtrim(rtrim(number_format((float)$ind['maximum'], 2, ',', ''), '0'), ',')) ?></td>
                <td>
                    <select name="tipo[<?= htmlspecialchars($idInd) ?>]" class="sel-tipo" <?= $vinculada || $maximoEntero === null ? 'disabled' : '' ?>>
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
        <a href="<?= $backUrl ?>" class="gapi-btn-secundario">Cancelar</a>
        <button type="submit" class="gapi-btn-primario">Vincular y traer notas</button>
    </div>
</form>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
