<?php
$titulo = 'Importar desde Planilla';
$css = <<<'CSS'
.tabla-prev { width:100%; border-collapse:collapse; font-size:.84rem; }
.tabla-prev th { background:#f8fafc; font-size:.72rem; text-transform:uppercase; letter-spacing:.05em;
    color:var(--texto-3); font-weight:600; padding:.5rem .6rem; border-bottom:2px solid var(--borde); text-align:center; }
.tabla-prev th:first-child { text-align:left; }
.tabla-prev td { padding:.4rem .6rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; text-align:center; }
.tabla-prev td:first-child { text-align:left; }
.tabla-prev tr.fila-skip td { opacity:.4; }
.tabla-prev tr.fila-import { background:#f0fdf4; }
.nombre-excel { font-weight:600; font-size:.83rem; }
.nombre-gapi  { font-size:.76rem; color:var(--texto-3); }
.badge { display:inline-block; font-size:.7rem; font-weight:700; border-radius:4px; padding:.1rem .4rem; }
.badge-nuevo     { background:#dbeafe; color:#1d4ed8; }
.badge-igual     { background:#f1f5f9; color:#64748b; }
.badge-diferente { background:#fef9c3; color:#854d0e; }
.badge-noenc     { background:#fee2e2; color:#991b1b; }
.col-num { font-variant-numeric:tabular-nums; }
.modo-radio { display:flex; flex-direction:column; gap:.5rem; padding:.75rem 1rem; background:#f8fafc;
    border:1px solid var(--borde); border-radius:var(--radio); margin-bottom:1rem; }
.modo-radio label { display:flex; align-items:flex-start; gap:.6rem; cursor:pointer; }
.modo-radio label strong { font-size:.87rem; }
.modo-radio label span  { font-size:.78rem; color:var(--texto-3); display:block; margin-top:.05rem; }
.tabla-tareas-det { font-size:.78rem; width:100%; border-collapse:collapse; }
.tabla-tareas-det th { background:#f1f5f9; padding:.35rem .5rem; text-align:left; }
.tabla-tareas-det td { padding:.3rem .5rem; border-bottom:1px solid #f1f5f9; }
.match-ok  { color:#15803d; }
.match-no  { color:#dc2626; }
details summary { cursor:pointer; font-size:.83rem; color:var(--primario); font-weight:600; margin-bottom:.5rem; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

<?php $backUrl = "/asignaciones/ver?id={$mcId}&tab={$tab}&anio_id={$anioId}"; ?>

<div class="pagina-header" style="margin-bottom:1.25rem">
    <div>
        <h2>Importar desde Planilla</h2>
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

<?php if (!empty($selectHojas)): ?>
<!-- ════════════════════ PASO 1.5: Seleccionar hoja ════════════════════ -->
<div class="card" style="max-width:560px">
    <h3 style="margin-top:0;font-size:1rem">El archivo tiene varias hojas — elegí cuál importar</h3>
    <form method="POST" action="/asignaciones/importar-planilla">
        <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
        <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <input type="hidden" name="tab"      value="<?= $tab ?>">
        <div style="display:flex;flex-direction:column;gap:.5rem;margin:.75rem 0 1rem">
            <?php foreach ($selectHojas as $i => $h): ?>
            <label style="display:flex;align-items:center;gap:.6rem;cursor:pointer;padding:.5rem .75rem;border:1px solid var(--borde);border-radius:var(--radio);<?= $i === 0 ? 'background:#f0f9ff;border-color:#7dd3fc;' : '' ?>">
                <input type="radio" name="hoja_path" value="<?= htmlspecialchars($h['path']) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                <span style="font-weight:600"><?= htmlspecialchars($h['nombre']) ?></span>
                <span style="font-size:.78rem;color:var(--texto-3)"><?= htmlspecialchars($h['path']) ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="gapi-btn-primario">Usar esta hoja →</button>
    </form>
</div>

<?php else: ?>
<!-- ════════════════════ PASO 1: Subir archivo ════════════════════ -->

<?php if (!empty($errorParseoMsj)): ?>
<div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:var(--radio);padding:.75rem 1rem;margin-bottom:1rem;color:#991b1b;font-size:.85rem">
    <strong>Error al procesar el archivo:</strong><br>
    <?= nl2br(htmlspecialchars($errorParseoMsj)) ?>
</div>
<?php endif; ?>

<div class="card" style="max-width:560px">
    <h3 style="margin-top:0;font-size:1rem">Seleccioná la planilla de proceso (.xlsx)</h3>
    <p style="color:var(--texto-3);font-size:.85rem;margin:.25rem 0 1rem">
        Subí tu planilla de proceso de Teams (no el reporte de Teams — la planilla donde cargaste las notas individualmente).
        El sistema detecta automáticamente los alumnos, las tareas y los tipos CP/CI/CD.
    </p>
    <form method="POST" action="/asignaciones/importar-planilla" enctype="multipart/form-data">
        <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
        <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <input type="hidden" name="tab"      value="<?= $tab ?>">
        <div class="upload-zone" id="drop-zone" onclick="document.getElementById('archivo-input').click()">
            <svg width="36" height="36" fill="none" viewBox="0 0 24 24">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5-5 5 5M12 15V3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <p><strong>Hacer clic</strong> para seleccionar la planilla</p>
            <p>o arrastrá aquí</p>
            <p class="upload-name" id="upload-name"></p>
        </div>
        <input type="file" id="archivo-input" name="archivo" accept=".xlsx" required style="display:none" onchange="mostrarNombrePlanilla(this)">
        <div style="margin-top:.75rem">
            <button type="submit" class="gapi-btn-primario">Analizar planilla →</button>
        </div>
    </form>
<script>
function mostrarNombrePlanilla(input) {
    var nm = document.getElementById('upload-name');
    if (!nm) return;
    if (input.files.length === 1) nm.textContent = input.files[0].name;
    else if (input.files.length > 1) nm.textContent = input.files.length + ' archivos seleccionados';
    else nm.textContent = '';
}
(function() {
    var zone = document.getElementById('drop-zone');
    if (!zone) return;
    zone.addEventListener('dragover', function(e) { e.preventDefault(); zone.classList.add('drag'); });
    zone.addEventListener('dragleave', function() { zone.classList.remove('drag'); });
    zone.addEventListener('drop', function(e) {
        e.preventDefault(); zone.classList.remove('drag');
        var inp = document.getElementById('archivo-input');
        inp.files = e.dataTransfer.files;
        mostrarNombrePlanilla(inp);
    });
})();
</script>
</div>

<?php endif; /* fin del else (no es selector de hojas) */ ?>

<?php else: /* ════════ PASO 2: Vista previa y opciones ════════ */
$data        = json_decode($parsedData, true);
$tareasList  = $data['tareas']  ?? [];
$alumnosList = $data['alumnos'] ?? [];
$hasCondCols = !empty($data['hasCondCols']);

$nTareas     = count($tareasList);
$nMatchTar   = count(array_filter($tareasList, fn($t) => !empty($t['gapi_id'])));
$nSinMatchT  = $nTareas - $nMatchTar;
$nAlumnos    = count($alumnosList);
$nMatchAlum  = count(array_filter($alumnosList, fn($a) => !empty($a['gapi_id'])));
$nConflicto  = count(array_filter($alumnosList, fn($a) => !empty($a['tiene_conflicto'])));
?>

<!-- Resumen de detección -->
<div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1rem">
    <div class="card" style="padding:.6rem 1rem;flex:1;min-width:160px">
        <div style="font-size:1.4rem;font-weight:700;color:var(--primario)"><?= $nTareas ?></div>
        <div style="font-size:.78rem;color:var(--texto-3)">tareas en Excel
            <span style="color:<?= $nSinMatchT > 0 ? '#dc2626' : '#15803d' ?>">
                (<?= $nMatchTar ?> matcheadas<?= $nSinMatchT > 0 ? ", {$nSinMatchT} sin match" : '' ?>)
            </span>
        </div>
    </div>
    <div class="card" style="padding:.6rem 1rem;flex:1;min-width:160px">
        <div style="font-size:1.4rem;font-weight:700;color:var(--primario)"><?= $nAlumnos ?></div>
        <div style="font-size:.78rem;color:var(--texto-3)">alumnos en Excel
            <span style="color:<?= ($nAlumnos - $nMatchAlum) > 0 ? '#dc2626' : '#15803d' ?>">
                (<?= $nMatchAlum ?> encontrados<?= ($nAlumnos - $nMatchAlum) > 0 ? ', ' . ($nAlumnos - $nMatchAlum) . ' no encontrados' : '' ?>)
            </span>
        </div>
    </div>
    <?php if ($nConflicto > 0): ?>
    <div class="card" style="padding:.6rem 1rem;flex:1;min-width:160px;border-left:3px solid #f59e0b">
        <div style="font-size:1.4rem;font-weight:700;color:#b45309"><?= $nConflicto ?></div>
        <div style="font-size:.78rem;color:var(--texto-3)">con datos distintos en GAPI</div>
    </div>
    <?php endif; ?>
</div>

<!-- Detalle de tareas — siempre visible -->
<div class="card" style="padding:.75rem;overflow-x:auto;margin-bottom:1rem">
    <p style="margin:0 0 .5rem;font-size:.8rem;font-weight:600;color:var(--texto-2)">Tareas detectadas en el Excel</p>
    <table class="tabla-tareas-det">
        <thead><tr>
            <th>Tarea en Excel</th><th>Tipo</th><th>Máx.</th><th>Estado en GAPI</th>
        </tr></thead>
        <tbody>
        <?php foreach ($tareasList as $tc): ?>
        <tr>
            <td><?= htmlspecialchars($tc['nombre']) ?></td>
            <td style="font-weight:700;color:<?= $tc['tipo']==='CP'?'#6d28d9':($tc['tipo']==='CI'?'#0369a1':($tc['tipo']==='CD'?'#92400e':'#64748b')) ?>">
                <?= htmlspecialchars($tc['tipo'] ?: '–') ?></td>
            <td><?= $tc['max'] ?></td>
            <td>
                <?php if (!empty($tc['gapi_id'])): ?>
                    <span style="color:#15803d">✓ Actualizar: <?= htmlspecialchars($tc['gapi_nombre'] ?? '') ?></span>
                <?php else: ?>
                    <span style="color:#2563eb">＋ Crear nueva <em style="color:var(--texto-3);font-size:.78rem">(solo en modo "Sobreescribir todo")</em></span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Opciones de conflicto -->
<form method="POST" action="/asignaciones/importar-planilla-confirmar" id="form-import">
    <input type="hidden" name="mc_id"    value="<?= $mcId ?>">
    <input type="hidden" name="etapa_id" value="<?= $etapaId ?>">
    <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
    <input type="hidden" name="tab"      value="<?= $tab ?>">
    <input type="hidden" name="datos"    value="<?= htmlspecialchars($parsedData) ?>">

    <!-- Tabla de alumnos -->
    <div class="card" style="padding:0;overflow:hidden;margin-bottom:1rem">
    <table class="tabla-prev" id="tabla-alumnos">
        <thead>
            <tr>
                <th id="th-chk" style="width:36px;display:none">
                    <input type="checkbox" id="chk-todos" title="Marcar todos" onchange="toggleTodos(this)">
                </th>
                <th style="text-align:left;min-width:180px">Alumno</th>
                <th colspan="<?= $hasCondCols ? 6 : 4 ?>">Excel</th>
                <th colspan="<?= $hasCondCols ? 6 : 4 ?>">GAPI actual</th>
                <th>Estado</th>
            </tr>
            <tr style="font-size:.7rem;color:var(--texto-3)">
                <th id="th-chk2" style="display:none"></th>
                <th></th>
                <th>CP</th><th>CI</th><th>CD</th><th style="border-right:2px solid var(--borde)">Total</th>
                <?php if ($hasCondCols): ?><th style="border-right:2px solid var(--borde);color:#166534">R</th><th style="border-right:2px solid var(--borde);color:#166534">I</th><?php endif; ?>
                <th>CP</th><th>CI</th><th>CD</th><th>Total</th>
                <?php if ($hasCondCols): ?><th style="color:#166534">R</th><th style="color:#166534">I</th><?php endif; ?>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($alumnosList as $idx => $a):
            $encontrado = !empty($a['gapi_id']);
            $tieneG     = !empty($a['tiene_datos_gapi']);
            $conflicto  = !empty($a['tiene_conflicto']);
            $estado = !$encontrado ? 'noenc'
                    : (!$tieneG    ? 'nuevo'
                    : ($conflicto  ? 'diferente' : 'igual'));
            $badge  = match($estado) {
                'noenc'    => '<span class="badge badge-noenc">No encontrado</span>',
                'nuevo'    => '<span class="badge badge-nuevo">Sin datos en GAPI</span>',
                'diferente'=> '<span class="badge badge-diferente">Diferente</span>',
                default    => '<span class="badge badge-igual">Igual</span>',
            };
            $rowData = htmlspecialchars(json_encode([
                'tiene_g' => $tieneG,
                'estado'  => $estado,
            ]));
        ?>
        <tr id="fila-<?= $idx ?>" data-idx="<?= $idx ?>" data-tiene-g="<?= $tieneG ? 1 : 0 ?>" data-encontrado="<?= $encontrado ? 1 : 0 ?>">
            <td id="td-chk-<?= $idx ?>" style="display:none">
                <?php if ($encontrado): ?>
                <input type="checkbox" name="incluir_alumno[]" value="<?= $idx ?>"
                       id="chk-a-<?= $idx ?>" <?= !$tieneG ? 'checked' : '' ?>>
                <?php endif; ?>
            </td>
            <td>
                <div class="nombre-excel"><?= htmlspecialchars($a['excel_nombre']) ?></div>
                <?php if ($a['gapi_nombre'] && $a['gapi_nombre'] !== $a['excel_nombre']): ?>
                <div class="nombre-gapi">→ <?= htmlspecialchars($a['gapi_nombre']) ?></div>
                <?php endif; ?>
            </td>
            <td class="col-num"><?= $a['cp_excel'] ?></td>
            <td class="col-num"><?= $a['ci_excel'] ?></td>
            <td class="col-num"><?= $a['cd_excel'] ?></td>
            <td class="col-num" style="border-right:2px solid var(--borde);font-weight:700"><?= $a['total_excel'] ?></td>
            <?php if ($hasCondCols): ?>
            <td class="col-num" style="border-right:2px solid var(--borde);color:#166534;font-weight:600"><?= htmlspecialchars($a['r_direct'] ?? '–') ?></td>
            <td class="col-num" style="border-right:2px solid var(--borde);color:#166534;font-weight:600"><?= htmlspecialchars($a['i_direct'] ?? '–') ?></td>
            <?php endif; ?>
            <td class="col-num"><?= $a['cp_gapi']    ?? '–' ?></td>
            <td class="col-num"><?= $a['ci_gapi']    ?? '–' ?></td>
            <td class="col-num"><?= $a['cd_gapi']    ?? '–' ?></td>
            <td class="col-num" style="font-weight:700"><?= $a['total_gapi'] ?? '–' ?></td>
            <?php if ($hasCondCols): ?>
            <td class="col-num" style="color:#64748b"><?= htmlspecialchars($a['r_gapi'] ?? '–') ?></td>
            <td class="col-num" style="color:#64748b"><?= htmlspecialchars($a['i_gapi'] ?? '–') ?></td>
            <?php endif; ?>
            <td><?= $badge ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <div class="card" style="margin-bottom:1rem;padding:1rem 1.25rem;border:2px solid var(--primario)">
        <p style="margin:0 0 .75rem;font-weight:600;font-size:.9rem">¿Qué hacer cuando ya hay datos en GAPI?</p>
        <div class="modo-radio" id="modos">
            <label>
                <input type="radio" name="modo" value="todo" checked onchange="actualizarModo()">
                <div>
                    <strong>Sobreescribir todo</strong>
                    <span>Reemplaza todos los puntajes de los alumnos encontrados. Si una tarea no existe en GAPI, la crea.</span>
                </div>
            </label>
            <label>
                <input type="radio" name="modo" value="valores" onchange="actualizarModo()">
                <div>
                    <strong>Sobreescribir los valores solamente</strong>
                    <span>Actualiza puntajes solo de las tareas que ya existen en GAPI. No crea tareas nuevas.</span>
                </div>
            </label>
            <label>
                <input type="radio" name="modo" value="actuales" onchange="actualizarModo()">
                <div>
                    <strong>Dejar los valores actuales</strong>
                    <span>Solo importa alumnos que no tienen datos en GAPI. Los que ya tienen calificaciones no se tocan.</span>
                </div>
            </label>
            <label>
                <input type="radio" name="modo" value="individual" onchange="actualizarModo()">
                <div>
                    <strong>Preguntar 1 a 1</strong>
                    <span>Marcás vos qué alumnos querés importar usando las casillas en la tabla.</span>
                </div>
            </label>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:.75rem;align-items:center">
        <a href="<?= $backUrl ?>" class="gapi-btn-secundario">Cancelar</a>
        <button type="submit" class="gapi-btn-primario" id="btn-confirmar">Confirmar importación</button>
    </div>
</form>

<script>
function actualizarModo() {
    var modo = document.querySelector('input[name="modo"]:checked').value;
    var thChk  = document.getElementById('th-chk');
    var thChk2 = document.getElementById('th-chk2');
    var esIndividual = (modo === 'individual');

    thChk.style.display  = esIndividual ? '' : 'none';
    thChk2.style.display = esIndividual ? '' : 'none';

    document.querySelectorAll('#tabla-alumnos tbody tr').forEach(function(tr) {
        var idx       = tr.dataset.idx;
        var tieneG    = tr.dataset.tieneG === '1';
        var encontrado= tr.dataset.encontrado === '1';
        var tdChk     = document.getElementById('td-chk-' + idx);
        if (tdChk) tdChk.style.display = esIndividual ? '' : 'none';

        // Resaltado según modo
        tr.classList.remove('fila-import', 'fila-skip');
        if (!encontrado) { tr.classList.add('fila-skip'); return; }

        var importar = false;
        if (modo === 'todo')       importar = true;
        else if (modo === 'valores')  importar = true;
        else if (modo === 'actuales') importar = !tieneG;
        else if (modo === 'individual') {
            var chk = document.getElementById('chk-a-' + idx);
            importar = chk && chk.checked;
        }
        tr.classList.add(importar ? 'fila-import' : 'fila-skip');
    });
}

function toggleTodos(chk) {
    document.querySelectorAll('input[name="incluir_alumno[]"]').forEach(function(c) {
        c.checked = chk.checked;
    });
    actualizarModo();
}

document.querySelectorAll('input[name="incluir_alumno[]"]').forEach(function(c) {
    c.addEventListener('change', actualizarModo);
});

actualizarModo();
</script>

<?php endif; ?>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
