<?php
$titulo = 'Importar desde Teams';
$css = <<<'CSS'
.tabla-import { width:100%; border-collapse:collapse; font-size:.85rem; }
.tabla-import th { background:#f8fafc; font-size:.72rem; text-transform:uppercase; letter-spacing:.05em; color:var(--texto-3); font-weight:600; padding:.5rem .75rem; border-bottom:2px solid var(--borde); text-align:left; }
.tabla-import td { padding:.4rem .75rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.tabla-import tr.excluida td { opacity:.4; }
.tabla-import tr.excluida td select { pointer-events:none; }
.badge-tipo { display:inline-block; font-size:.7rem; font-weight:700; border-radius:4px; padding:.1rem .45rem; }
.badge-cp { background:#ede9fe; color:#6d28d9; }
.badge-ci { background:#e0f2fe; color:#0369a1; }
.badge-cd { background:#fef3c7; color:#92400e; }
.sel-tipo { font-size:.82rem; padding:.25rem .4rem; border:1px solid var(--borde); border-radius:var(--radio); background:#fff; }
.rango-bar { display:flex; gap:.75rem; align-items:center; flex-wrap:wrap; background:#f0f9ff; border:1px solid #bae6fd; border-radius:var(--radio); padding:.6rem 1rem; margin-bottom:1rem; font-size:.85rem; }
.rango-bar select { font-size:.84rem; padding:.3rem .6rem; border:1px solid var(--borde); border-radius:var(--radio); background:#fff; }
.dist-bar { display:flex; gap:1.5rem; font-size:.82rem; margin-top:.5rem; }
.dist-item { display:flex; align-items:center; gap:.35rem; }
.info-match { font-size:.82rem; color:var(--texto-3); margin-bottom:.75rem; padding:.5rem .75rem; background:#f8fafc; border-radius:var(--radio); border-left:3px solid var(--primario); }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

<?php
$backUrl = "/asignaciones/ver?id={$mcId}&tab={$tab}&anio_id={$anioId}";
?>

<div class="pagina-header" style="margin-bottom:1.25rem">
    <div>
        <h2>Importar desde Teams</h2>
        <p style="color:var(--texto-3);font-size:.875rem;margin:.15rem 0 0">
            <?= htmlspecialchars($asignacion['materia_nombre']) ?> ·
            <?= htmlspecialchars($asignacion['grado_nombre'] ?? '') ?>
            <?= htmlspecialchars($asignacion['seccion'] ?? '') ?> ·
            <?= htmlspecialchars($etapaNombre) ?>
        </p>
    </div>
    <a href="<?= $backUrl ?>" class="gapi-btn-secundario" style="font-size:.83rem">← Volver</a>
</div>

<?php if (!isset($parsedData)): ?>
<!-- ════════════════════ PASO 1: Subir archivo ════════════════════ -->
<div class="card" style="max-width:560px">
    <h3 style="margin-top:0;font-size:1rem">Seleccioná el archivo de Teams</h3>
    <ol style="color:var(--texto-2);font-size:.86rem;line-height:1.65;padding-left:1.2rem;margin:.4rem 0 1.1rem">
        <li>En Teams, abrí las calificaciones y elegí <strong>Exportar → Excel</strong>.</li>
        <li>Tocá <strong>Cargar archivo</strong> y seleccioná ese Excel.</li>
        <li>Cuando el archivo esté cargado, el botón pasa a <strong>Analizar archivo</strong>: presionalo y el sistema detectará los ejercicios y los alumnos automáticamente.</li>
    </ol>
    <form method="POST" action="/asignaciones/importar" enctype="multipart/form-data" id="form-subir">
        <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
        <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <input type="hidden" name="tab"      value="<?= $tab ?>">
        <input type="file" id="archivo-input" name="archivo" accept=".xlsx" required style="display:none" onchange="mostrarNombreArchivo(this)">
        <div style="margin-top:1rem;display:flex;align-items:center;gap:.75rem;flex-wrap:wrap">
            <button type="button" class="gapi-btn-primario" id="btn-archivo" onclick="accionBoton()">Cargar archivo</button>
            <span class="upload-name" id="upload-name" style="font-size:.85rem;color:var(--texto-2)"></span>
        </div>
    </form>
<script>
var archivoCargado = false;
function accionBoton() {
    if (archivoCargado) {
        document.getElementById('form-subir').submit();      // Analizar
    } else {
        document.getElementById('archivo-input').click();    // Cargar
    }
}
function mostrarNombreArchivo(input) {
    var nm  = document.getElementById('upload-name');
    var btn = document.getElementById('btn-archivo');
    if (input.files.length >= 1) {
        if (nm) nm.textContent = input.files.length === 1
            ? input.files[0].name
            : input.files.length + ' archivos seleccionados';
        archivoCargado = true;
        if (btn) btn.textContent = 'Analizar archivo →';
    } else {
        if (nm) nm.textContent = '';
        archivoCargado = false;
        if (btn) btn.textContent = 'Cargar archivo';
    }
}
</script>
</div>

<?php else: /* PASO 2: Configurar y confirmar */ ?>
<?php
$data = json_decode($parsedData, true);
$tareasList = $data['tareas'] ?? [];
$scoresMap  = $data['scores'] ?? [];
$nTareas    = count($tareasList);

// Calcular alumnos matcheados (preview)
$alumnosDb   = (new Alumno())->listarPorCursoAdmin($asignacion['curso_id']);
$nAlumnosDb  = count($alumnosDb);

// El rango "desde" arranca en la PRIMERA tarea ya cargada en esta etapa
// (el inicio del bloque de tareas de la etapa; match por nombre exacto).
// Si la etapa todavía no tiene tareas, arranca desde el inicio (todo).
$existentesEtapa   = (new Tarea())->listarPorEtapa($etapaId, 0);
$nombresExistentes = [];
foreach ($existentesEtapa as $te) { $nombresExistentes[trim($te['nombre'])] = true; }
$defaultDesde = 0;
foreach ($tareasList as $i => $t) {
    if (isset($nombresExistentes[trim($t['nombre'])])) { $defaultDesde = $i; break; }
}
?>

<div class="info-match">
    <strong><?= $nTareas ?></strong> tareas detectadas ·
    <strong><?= $nAlumnosDb ?></strong> alumnos en la sección
</div>

<form method="POST" action="/asignaciones/importar-confirmar" id="form-import">
    <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
    <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
    <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
    <input type="hidden" name="tab"      value="<?= $tab ?>">
    <input type="hidden" name="datos"    value="<?= htmlspecialchars($parsedData) ?>">

    <!-- Selector de rango -->
    <div class="rango-bar">
        <span><strong>Importar desde:</strong></span>
        <select id="sel-desde" onchange="aplicarRango()">
            <?php foreach ($tareasList as $i => $t): ?>
            <option value="<?= $i ?>" <?= $i === $defaultDesde ? 'selected' : '' ?>><?= htmlspecialchars($t['nombre']) ?></option>
            <?php endforeach; ?>
        </select>
        <span><strong>hasta:</strong></span>
        <select id="sel-hasta" onchange="aplicarRango()">
            <?php foreach ($tareasList as $i => $t): ?>
            <option value="<?= $i ?>" <?= $i === $nTareas - 1 ? 'selected' : '' ?>>
                <?= htmlspecialchars($t['nombre']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <span style="color:var(--texto-3);font-size:.8rem" id="lbl-cuenta"></span>
    </div>

    <!-- Tabla de tareas -->
    <div class="card" style="padding:0;overflow:hidden;margin-bottom:1rem">
    <table class="tabla-import" id="tabla-tareas">
        <thead>
            <tr>
                <th style="width:36px"><input type="checkbox" id="chk-todos" onchange="toggleTodos(this)" checked title="Seleccionar todo"></th>
                <th>Tarea</th>
                <th style="width:80px">Máx. pts.</th>
                <th style="width:110px">Tipo (CP/CI/CD)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tareasList as $i => $t): ?>
        <tr id="fila-<?= $i ?>">
            <td>
                <input type="checkbox" name="incluir[]" value="<?= $i ?>"
                       id="chk-<?= $i ?>" checked onchange="actualizarFila(<?= $i ?>)">
            </td>
            <td style="font-size:.84rem"><?= htmlspecialchars($t['nombre']) ?></td>
            <td style="text-align:center;font-weight:600">
                <?= $t['max'] > 0 ? $t['max'] : '<span style="color:#dc2626">0</span>' ?>
            </td>
            <td>
                <select name="tipo[<?= $i ?>]" id="tipo-<?= $i ?>" class="sel-tipo" onchange="actualizarDist()">
                    <option value="">— Sin tipo (auxiliar)</option>
                    <option value="CP" selected>CP</option>
                    <option value="CI">CI</option>
                    <option value="CD">CD</option>
                </select>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Distribución CP/CI/CD en tiempo real -->
    <div style="background:#f8fafc;border:1px solid var(--borde);border-radius:var(--radio);padding:.6rem 1rem;margin-bottom:1rem;font-size:.84rem">
        <strong>Distribución actual:</strong>
        <span class="dist-bar">
            <span class="dist-item badge-cp" id="dist-cp">CP: —</span>
            <span class="dist-item badge-ci" id="dist-ci">CI: —</span>
            <span class="dist-item badge-cd" id="dist-cd">CD: —</span>
            <span id="dist-aviso" style="color:#dc2626;font-weight:600;display:none">⚠ No cumple 70/15/15</span>
        </span>
    </div>

    <div style="display:flex;gap:.75rem;justify-content:flex-end">
        <a href="<?= $backUrl ?>" class="gapi-btn-secundario">Cancelar</a>
        <button type="submit" class="gapi-btn-primario" id="btn-confirmar">Importar tareas y calificaciones</button>
    </div>
</form>

<script>
var maxPts = <?= json_encode(array_column($tareasList, 'max', null)) ?>;
var nTareas = <?= $nTareas ?>;

function actualizarFila(i) {
    var chk = document.getElementById('chk-' + i);
    document.getElementById('fila-' + i).classList.toggle('excluida', !chk.checked);
    actualizarDist();
}

function toggleTodos(master) {
    for (var i = 0; i < nTareas; i++) {
        var chk = document.getElementById('chk-' + i);
        if (chk) { chk.checked = master.checked; actualizarFila(i); }
    }
}

function aplicarRango() {
    var desde = parseInt(document.getElementById('sel-desde').value);
    var hasta = parseInt(document.getElementById('sel-hasta').value);
    if (hasta < desde) hasta = desde;
    var cnt = 0;
    for (var i = 0; i < nTareas; i++) {
        var chk = document.getElementById('chk-' + i);
        if (chk) {
            chk.checked = (i >= desde && i <= hasta);
            actualizarFila(i);
            if (chk.checked) cnt++;
        }
    }
    document.getElementById('lbl-cuenta').textContent = cnt + ' seleccionadas';
}

function actualizarDist() {
    var totales = {CP:0, CI:0, CD:0};
    for (var i = 0; i < nTareas; i++) {
        var chk = document.getElementById('chk-' + i);
        if (!chk || !chk.checked) continue;
        var tipo = document.getElementById('tipo-' + i);
        if (!tipo) continue;
        totales[tipo.value] += maxPts[i] || 0;
    }
    var total = totales.CP + totales.CI + totales.CD;
    var pct = function(v) { return total > 0 ? Math.round(v / total * 100) : 0; };
    var cp = pct(totales.CP), ci = pct(totales.CI), cd = pct(totales.CD);
    document.getElementById('dist-cp').textContent = 'CP: ' + totales.CP + ' pts (' + cp + '%)';
    document.getElementById('dist-ci').textContent = 'CI: ' + totales.CI + ' pts (' + ci + '%)';
    document.getElementById('dist-cd').textContent = 'CD: ' + totales.CD + ' pts (' + cd + '%)';
    var cumple = (cp >= 65 && cp <= 75 && ci >= 10 && ci <= 20 && cd >= 10 && cd <= 20);
    document.getElementById('dist-aviso').style.display = (!cumple && total > 0) ? '' : 'none';
}

// Inicializar
aplicarRango();
actualizarDist();
</script>
<?php endif; ?>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
