<?php
$tiposLabel = [
    'responsabilidad'        => 'Responsabilidad',
    'integracion'            => 'Integración',
    'ausencia'               => 'Ausencias',
    'ausencia_justificada'   => 'Ausencia Justificada',
    'ausencia_injustificada' => 'Ausencia Injustificada',
    'ausencia_comunicada'    => 'Ausencia Comunicada',
    'llegada_tardia'         => 'Llegadas Tardías',
    'observacion'            => 'Observaciones',
    'entrevista'             => 'Entrevistas',
];
$tiposConSigno = ['responsabilidad', 'integracion'];
$titulo = 'Importar PDF — Registro anecdótico';
$css = <<<'CSS'
.imp-wrap { max-width:680px; }
    .imp-back  { display:inline-flex; align-items:center; gap:.35rem; font-size:.82rem; color:var(--texto-3); text-decoration:none; margin-bottom:1.1rem; }
    .imp-back:hover { color:var(--primario); }

    /* Upload form */
    .imp-card {
        background:#fff; border:1px solid var(--borde); border-radius:12px;
        padding:1.4rem 1.5rem; display:flex; flex-direction:column; gap:1rem;
    }
    .imp-fgroup { display:flex; flex-direction:column; gap:.28rem; }
    .imp-fgroup label { font-size:.78rem; color:var(--texto-3); font-weight:500; }
    .imp-fgroup select,
    .imp-fgroup input[type=file] {
        padding:.42rem .65rem; border:1px solid var(--borde); border-radius:8px;
        font-size:.87rem; background:#fff; color:var(--texto);
        transition:border-color .15s; width:100%; box-sizing:border-box;
    }
    .imp-fgroup select:focus,
    .imp-fgroup input[type=file]:focus { outline:none; border-color:var(--primario); }
    .imp-fgroup input[type=file] { padding:.36rem .5rem; cursor:pointer; }
    .imp-hint { font-size:.75rem; color:var(--texto-3); margin:-.15rem 0 0; line-height:1.4; }

    /* Preview */
    .prev-resumen {
        background:#f8fafc; border:1px solid var(--borde); border-radius:10px;
        padding:.7rem 1rem; font-size:.82rem; color:var(--texto-2); margin-bottom:1rem;
        display:flex; gap:1.2rem; flex-wrap:wrap;
    }
    .prev-resumen strong { color:var(--texto); }

    .est-bloque {
        background:#fff; border:1px solid var(--borde); border-radius:10px;
        margin-bottom:.6rem; overflow:hidden;
    }
    .est-header {
        display:flex; align-items:center; gap:.6rem;
        padding:.55rem .85rem; font-size:.83rem;
    }
    .est-header.match   { border-left:3px solid #16a34a; }
    .est-header.nomatch { border-left:3px solid #f59e0b; background:#fffbeb; }

    .est-icono-ok  { color:#16a34a; flex-shrink:0; }
    .est-icono-no  { color:#f59e0b; flex-shrink:0; }

    .est-nombre-pdf { font-weight:600; }
    .est-flecha     { color:var(--texto-3); font-size:.8rem; }
    .est-nombre-db  { color:var(--texto-2); font-style:italic; }
    .est-sin-match  { color:#92400e; font-size:.78rem; margin-left:auto; }
    .est-cant       { font-size:.72rem; color:var(--texto-3); margin-left:auto; }

    .est-ans { padding:.25rem .5rem .3rem; display:flex; flex-direction:column; gap:.15rem; border-top:1px solid var(--borde); background:#fafafa; }
    .est-an-fila {
        display:grid; grid-template-columns:auto auto auto 1fr;
        align-items:center; gap:.5rem; padding:.22rem .35rem;
        font-size:.79rem; border-radius:6px;
    }
    .est-an-fila:hover { background:#f0f4f8; }
    .est-an-fecha { color:var(--texto-3); font-size:.73rem; white-space:nowrap; }
    .est-an-tipo  {
        font-size:.68rem; font-weight:600; padding:.1rem .45rem; border-radius:20px;
        white-space:nowrap;
    }
    .tipo-responsabilidad  { background:#eff6ff; color:#1d4ed8; }
    .tipo-integracion      { background:#f5f3ff; color:#7c3aed; }
    .tipo-ausencia         { background:#fff7ed; color:#c2410c; }
    .tipo-ausencia_justificada   { background:#fff7ed; color:#c2410c; }
    .tipo-ausencia_injustificada { background:#fef2f2; color:#dc2626; }
    .tipo-ausencia_comunicada    { background:#fff7ed; color:#b45309; }
    .tipo-llegada_tardia   { background:#fefce8; color:#a16207; }
    .tipo-observacion      { background:#f0fdf4; color:#166534; }
    .tipo-entrevista       { background:#f0fdfa; color:#0f766e; }

    .est-an-signo {
        font-size:.7rem; font-weight:800; width:18px; height:18px;
        border-radius:50%; display:inline-flex; align-items:center; justify-content:center;
        flex-shrink:0;
    }
    .signo-pos { background:#dcfce7; color:#16a34a; }
    .signo-neg { background:#fee2e2; color:#dc2626; }
    .est-an-texto { color:var(--texto-2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

    .est-manual-select {
        margin-left:auto; font-size:.78rem; padding:.18rem .45rem;
        border:1px solid #fcd34d; border-radius:6px; background:#fffbeb;
        color:#92400e; max-width:220px; cursor:pointer;
    }
    .est-manual-select:focus { outline:none; border-color:#f59e0b; }
    .imp-acciones { display:flex; gap:.6rem; align-items:center; margin-top:.4rem; }

    .flash-ok, .flash-error { max-width:680px; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<a href="/registros/anotaciones" class="imp-back">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Volver a Anotaciones
    </a>

    <?php
    $tipoImport = $preview['tipo'] ?? ($_GET['tipo'] ?? 'registro');
    $tipoLabel  = $tipoImport === 'teams' ? 'Teams' : 'Registro oficial (PDF)';
    ?>
    <h2 style="font-size:1.05rem; font-weight:700; margin:0 0 1.1rem;">
        Registro anecdótico <span style="font-weight:400; color:var(--texto-3); font-size:.88rem;">— Importar <?= htmlspecialchars($tipoLabel) ?></span>
    </h2>

    <?php if ($flash): ?>
    <div class="flash-<?= $flash['tipo'] === 'ok' ? 'ok' : 'error' ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

<div class="imp-wrap">

<?php if (!$preview): ?>
<!-- ══ FORMULARIO DE SUBIDA ══ -->
<div class="imp-card">
    <!-- El texto se extrae en el browser con PDF.js; se envía como texto plano -->
    <form id="imp-form" method="post" action="/registros/importar"
          style="display:flex; flex-direction:column; gap:.9rem;">
        <input type="hidden" name="texto_extraido" id="texto-extraido" value="">
        <input type="hidden" name="tipo" value="<?= htmlspecialchars($tipoImport) ?>">
        <input type="hidden" name="num_archivos" id="num-archivos" value="1">

        <div class="imp-fgroup">
            <label for="imp-mc">Curso / Materia</label>
            <select id="imp-mc" name="mc_id" required style="font-family:monospace,sans-serif;">
                <?php $mcIdPre = (int)($_GET['mc_id'] ?? 0); ?>
                <option value="">— Seleccioná el curso que corresponde al PDF —</option>
                <?php foreach ($cursos as $c): ?>
                <?php
                $sec  = seccionCorta($c['grado_nombre'] ?? '', $c['seccion'] ?? '', $c['especialidad_nombre'] ?? null);
                $etiq = str_pad($sec, 12) . $c['materia'];
                ?>
                <option value="<?= $c['id'] ?>" <?= $mcIdPre === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($etiq) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <div class="upload-zone" id="drop-zone" onclick="document.getElementById('imp-archivo').click()">
                <svg width="36" height="36" fill="none" viewBox="0 0 24 24">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5-5 5 5M12 15V3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <p><strong>Hacer clic</strong> para seleccionar el PDF</p>
                <p>o arrastrá aquí — podés seleccionar varios archivos</p>
                <p class="upload-name" id="upload-name"></p>
            </div>
            <input type="file" id="imp-archivo" accept=".pdf" multiple required style="display:none" onchange="mostrarNombreReg(this)">
        </div>

        <div style="display:flex; align-items:center; gap:.75rem;">
            <button type="submit" id="imp-btn" class="gapi-btn-primario" style="font-size:.87rem">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Procesar
            </button>
            <span id="imp-estado" style="font-size:.8rem;color:var(--texto-3);display:none;"></span>
        </div>
    </form>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js" crossorigin="anonymous"></script>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc =
    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.worker.min.js';

async function extraerLineasPdf(file) {
    var buf     = await file.arrayBuffer();
    var pdf     = await pdfjsLib.getDocument({ data: buf }).promise;
    var lineas  = [];
    for (var p = 1; p <= pdf.numPages; p++) {
        var page    = await pdf.getPage(p);
        var content = await page.getTextContent();
        var filas   = {};
        content.items.forEach(function(item) {
            if (!item.str) return;
            var y = Math.round(item.transform[5] / 3) * 3;
            if (!filas[y]) filas[y] = [];
            filas[y].push({ x: item.transform[4], str: item.str });
        });
        Object.keys(filas).map(Number)
            .sort(function(a, b) { return b - a; })
            .forEach(function(y) {
                var linea = filas[y]
                    .sort(function(a, b) { return a.x - b.x; })
                    .map(function(i) { return i.str; })
                    .join(' ')
                    .trim();
                if (linea) lineas.push(linea);
            });
    }
    return lineas;
}

document.getElementById('imp-form').addEventListener('submit', async function(e) {
    var files = document.getElementById('imp-archivo').files;
    if (!files.length) return;

    e.preventDefault();

    var btn    = document.getElementById('imp-btn');
    var estado = document.getElementById('imp-estado');
    btn.disabled         = true;
    estado.style.display = 'inline';

    try {
        var todasLineas = [];
        for (var i = 0; i < files.length; i++) {
            estado.textContent = files.length > 1
                ? 'Leyendo archivo ' + (i + 1) + ' de ' + files.length + '…'
                : 'Leyendo PDF…';
            var lineas = await extraerLineasPdf(files[i]);
            if (i > 0) todasLineas.push('');   // separador entre archivos
            todasLineas = todasLineas.concat(lineas);
        }

        document.getElementById('texto-extraido').value = todasLineas.join('\n');
        document.getElementById('num-archivos').value   = files.length;
        estado.textContent = 'Enviando…';
        this.submit();

    } catch (err) {
        btn.disabled         = false;
        estado.style.display = 'none';
        alert('No se pudo leer el PDF: ' + err.message);
    }
});

function mostrarNombreReg(input) {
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
        var inp = document.getElementById('imp-archivo');
        inp.files = e.dataTransfer.files;
        mostrarNombreReg(inp);
    });
})();
</script>

<?php else: ?>
<!-- ══ VISTA PREVIA ══ -->
<?php
$filas       = $preview['filas'];
$mcId        = $preview['mc_id'];
$cursoActual = null;
foreach ($cursos as $c) {
    if ((int)$c['id'] === $mcId) { $cursoActual = $c; break; }
}
$totalAns   = 0;
$matchados  = 0;
$sinMatch   = 0;
$sinAns     = 0;
foreach ($filas as $f) {
    if ($f['alumno_id']) { $matchados++; $totalAns += count($f['anotaciones']); }
    else                  $sinMatch++;
    if (empty($f['anotaciones'])) $sinAns++;
}
?>

<?php if ($existentes > 0): ?>
<div style="background:#fef3c7;border:1px solid #fcd34d;border-radius:8px;padding:.65rem 1rem;font-size:.83rem;color:#92400e;margin-bottom:.85rem;display:flex;align-items:center;gap:.6rem;">
    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" style="flex-shrink:0"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="1.8"/><line x1="12" y1="9" x2="12" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="12" y1="17" x2="12.01" y2="17" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
    Este curso ya tiene <strong style="margin:0 .2rem"><?= $existentes ?></strong> anotación<?= $existentes !== 1 ? 'es' : '' ?> registrada<?= $existentes !== 1 ? 's' : '' ?>. Al confirmar, solo se reemplazan las anotaciones del <strong>registro que elijas</strong> abajo (por sus fechas); las de otros registros no se tocan.
</div>
<?php endif; ?>
<div class="prev-resumen">
    <?php if ($cursoActual): ?>
    <span>
        <?php
        $sec = seccionCorta($cursoActual['grado_nombre'] ?? '', $cursoActual['seccion'] ?? '', $cursoActual['especialidad_nombre'] ?? null);
        ?>
        <strong>Curso:</strong> <?= htmlspecialchars("$sec · {$cursoActual['materia']}") ?>
    </span>
    <?php endif; ?>
    <span><strong>Origen:</strong> <?= htmlspecialchars($tipoLabel) ?><?php if (($preview['num_archivos'] ?? 1) > 1): ?> · <?= (int)$preview['num_archivos'] ?> archivos<?php endif; ?></span>
    <span><strong><?= $totalAns ?></strong> anotaciones en el PDF (elegí abajo qué registro importar)</span>
    <span><strong><?= $matchados ?></strong> alumnos identificados</span>
    <?php if ($sinMatch > 0): ?>
    <span style="color:#92400e"><strong><?= $sinMatch ?></strong> sin coincidencia — asignar manualmente</span>
    <?php endif; ?>
</div>

<?php foreach ($filas as $i => $fila): ?>
<?php
$matched = $fila['alumno_id'] !== null;
$anns    = $fila['anotaciones'];
?>
<div class="est-bloque">
    <div class="est-header <?= $matched ? 'match' : 'nomatch' ?>">
        <?php if ($matched): ?>
            <svg class="est-icono-ok" width="14" height="14" fill="none" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <?php else: ?>
            <svg class="est-icono-no" width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="1.8"/><line x1="12" y1="9" x2="12" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="12" y1="17" x2="12.01" y2="17" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
        <?php endif; ?>
        <span class="est-nombre-pdf"><?= htmlspecialchars($fila['nombre_pdf']) ?></span>
        <?php if ($matched && $fila['alumno_db'] !== null): ?>
            <span class="est-flecha">→</span>
            <span class="est-nombre-db"><?= htmlspecialchars($fila['alumno_db']) ?></span>
        <?php endif; ?>
        <?php if (!$matched): ?>
            <select name="manual_match[<?= $i ?>]" form="form-confirmar" class="est-manual-select">
                <option value="">— Omitir —</option>
                <?php foreach ($alumnosCurso as $al): ?>
                <option value="<?= (int)$al['id'] ?>"><?= htmlspecialchars($al['nombre_registro'] ?: $al['nombre_completo']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php elseif (!empty($anns)): ?>
            <span class="est-cant"><?= count($anns) ?> anotación<?= count($anns) !== 1 ? 'es' : '' ?></span>
        <?php else: ?>
            <span class="est-cant" style="color:#16a34a;">sin anotaciones en este PDF</span>
        <?php endif; ?>
    </div>

    <?php if ($matched && !empty($anns)): ?>
    <div class="est-ans">
        <?php foreach ($anns as $an): ?>
        <?php
        $tipoKey = $an['tipo'];
        $tipoNom = $tiposLabel[$tipoKey] ?? $tipoKey;
        ?>
        <div class="est-an-fila">
            <span class="est-an-fecha"><?= (new DateTime($an['fecha']))->format('d/m') ?></span>
            <span class="est-an-tipo tipo-<?= htmlspecialchars($tipoKey) ?>"><?= htmlspecialchars($tipoNom) ?></span>
            <?php if (in_array($tipoKey, $tiposConSigno, true) && $an['signo'] !== null): ?>
                <span class="est-an-signo <?= $an['signo'] == 1 ? 'signo-pos' : 'signo-neg' ?>"><?= $an['signo'] == 1 ? '+' : '−' ?></span>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <span class="est-an-texto" title="<?= htmlspecialchars($an['texto']) ?>"><?= htmlspecialchars($an['texto']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endforeach; ?>

<form method="post" action="/registros/importar/confirmar" id="form-confirmar"></form>

<!-- Selección del registro (período) al que corresponde el PDF -->
<div class="imp-card" style="margin-bottom:1rem; padding:1rem 1.2rem; gap:.7rem;">
    <div class="imp-fgroup">
        <label for="imp-periodo"><strong>¿Qué registro querés importar?</strong></label>
        <select id="imp-periodo" name="periodo_id" form="form-confirmar" required onchange="alCambiarPeriodo(this)">
            <option value="">— Seleccioná el registro —</option>
            <?php foreach ($periodos as $p): ?>
            <?php
            $fi   = $p['fecha_inicio'] ? (new DateTime($p['fecha_inicio']))->format('d/m/Y') : '';
            $ff   = $p['fecha_fin']    ? (new DateTime($p['fecha_fin']))->format('d/m/Y') : '';
            $rango = $fi ? " ($fi – $ff)" : '';
            $cant  = (int)($conteoPorPeriodo[(int)$p['id']] ?? 0);
            ?>
            <option value="<?= (int)$p['id'] ?>" data-cant="<?= $cant ?>">Registro <?= (int)$p['numero'] ?><?= $rango ?> · <?= (int)$p['etapa'] ?>ª etapa — <?= $cant ?> del PDF</option>
            <?php endforeach; ?>
            <option value="nuevo" data-cant="-1">+ Agregar un nuevo registro…</option>
        </select>
        <p class="imp-hint">Se importan solo las anotaciones del PDF que caen dentro de las fechas del registro elegido (se reemplaza solo ese período). Podés importar de a un registro por vez.</p>
    </div>
    <div id="periodo-nuevo" style="display:none; flex-direction:column; gap:.6rem; border-top:1px solid var(--borde); padding-top:.7rem;">
        <div class="imp-fgroup">
            <label for="np-etapa">Etapa del nuevo registro</label>
            <select id="np-etapa" name="etapa" form="form-confirmar">
                <option value="1">1ª etapa</option>
                <option value="2">2ª etapa</option>
            </select>
        </div>
        <div style="display:flex; gap:.8rem; flex-wrap:wrap;">
            <div class="imp-fgroup" style="flex:1; min-width:140px;">
                <label for="np-fi">Fecha de inicio</label>
                <input type="date" id="np-fi" name="fecha_inicio" form="form-confirmar">
            </div>
            <div class="imp-fgroup" style="flex:1; min-width:140px;">
                <label for="np-ff">Fecha de fin</label>
                <input type="date" id="np-ff" name="fecha_fin" form="form-confirmar">
            </div>
        </div>
    </div>
</div>

<div class="imp-acciones">
    <button type="submit" form="form-confirmar" id="btn-confirmar" class="gapi-btn-primario" disabled>
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span id="btn-confirmar-txt">Elegí un registro para importar</span>
    </button>
    <a href="/registros/importar?cancelar=1" class="gapi-btn-secundario" style="font-size:.85rem;">Cancelar</a>
</div>

<script>
function alCambiarPeriodo(sel) {
    var v   = sel.value;
    var es  = (v === 'nuevo');

    // Mostrar/ocultar los campos del nuevo registro
    var box = document.getElementById('periodo-nuevo');
    box.style.display = es ? 'flex' : 'none';
    document.getElementById('np-fi').required = es;
    document.getElementById('np-ff').required = es;

    // Ajustar el botón de confirmar según el registro elegido
    var btn = document.getElementById('btn-confirmar');
    var txt = document.getElementById('btn-confirmar-txt');
    var op  = sel.selectedOptions[0];
    var cant = op ? parseInt(op.dataset.cant) : NaN;

    if (v === '') {
        btn.disabled = true;
        txt.textContent = 'Elegí un registro para importar';
    } else if (es) {
        btn.disabled = false;
        txt.textContent = 'Confirmar importación del nuevo registro';
    } else {
        btn.disabled = (cant === 0);
        txt.textContent = cant === 0
            ? 'Ese registro no tiene anotaciones en el PDF'
            : 'Importar ' + cant + ' anotacion' + (cant === 1 ? '' : 'es') + ' de este registro';
    }
}
</script>

<?php endif; ?>
</div>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
