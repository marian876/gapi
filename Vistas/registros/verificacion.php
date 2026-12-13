<?php
$titulo = 'Verificación — Registro anecdótico';
$css = <<<'CSS'
.ver-wrap { max-width:700px; }

    .ver-card {
        background:var(--fondo); border:1px solid var(--borde); border-radius:12px;
        padding:1.4rem 1.5rem; display:flex; flex-direction:column; gap:1rem;
    }
    .ver-fgroup { display:flex; flex-direction:column; gap:.28rem; }
    .ver-fgroup label { font-size:.78rem; color:var(--texto-3); font-weight:500; }
    .ver-fgroup input[type=file] {
        padding:.42rem .65rem; border:1px solid var(--borde); border-radius:8px;
        font-size:.87rem; background:var(--fondo); color:var(--texto-1);
        width:100%; box-sizing:border-box; cursor:pointer;
    }
    .ver-hint { font-size:.75rem; color:var(--texto-3); margin:-.1rem 0 0; line-height:1.4; }

    .ver-estado {
        font-size:.82rem; color:var(--texto-3); padding:.4rem 0; min-height:1.5rem;
    }

    /* Resumen */
    .ver-resumen {
        display:flex; gap:1.5rem; flex-wrap:wrap;
        padding:.7rem 1rem; border-radius:10px;
        background:var(--fondo); border:1px solid var(--borde);
        font-size:.83rem; color:var(--texto-2); margin-bottom:1rem;
    }
    .ver-resumen strong { color:var(--texto-1); }
    .ver-ok {
        display:flex; align-items:center; gap:.6rem;
        padding:.85rem 1rem; border-radius:10px;
        background:#dcfce7; border:1px solid #86efac;
        color:#15803d; font-size:.88rem; font-weight:600;
        margin-bottom:1rem;
    }
    .ver-ok svg { flex-shrink:0; }

    /* Conflictos */
    .conf-titulo {
        display:flex; align-items:center; gap:.5rem;
        font-size:.83rem; font-weight:600; color:#dc2626;
        margin-bottom:.65rem;
    }
    .conf-bloque {
        border:1px solid #fecaca; border-radius:10px;
        margin-bottom:.55rem; overflow:hidden;
    }
    .conf-header {
        display:flex; align-items:baseline; gap:.6rem;
        padding:.5rem .85rem; background:#fff5f5;
        border-bottom:1px solid #fecaca;
    }
    .conf-nombre { font-size:.85rem; font-weight:700; color:var(--texto-1); }
    .conf-fecha  { font-size:.78rem; color:#b91c1c; font-weight:600; margin-left:auto; }

    .conf-anots { padding:.3rem .5rem .4rem; display:flex; flex-direction:column; gap:.18rem; background:#fff; }
    .conf-an {
        display:grid; grid-template-columns:2.4rem 1fr;
        gap:.35rem; align-items:start;
        padding:.18rem .35rem; border-radius:5px; font-size:.8rem;
    }
    .conf-an.es-ausencia { background:#fee2e2; }
    .conf-an.es-otro     { background:#fef9c3; }
    .conf-an-tipo { text-align:center; font-weight:700; font-size:.72rem; }
    .conf-an-texto { color:var(--texto-2); }

    .conf-warning {
        display:flex; align-items:flex-start; gap:.5rem;
        font-size:.75rem; color:#92400e;
        background:#fffbeb; border:1px solid #fde68a;
        border-radius:6px; padding:.35rem .65rem; margin-top:.35rem;
    }
CSS;
$mainClase = 'ver-wrap';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header" style="margin-bottom:1.2rem">
        <h2>Verificación de registros</h2>
    </div>

    <!-- Formulario de carga -->
    <div class="ver-card" style="margin-bottom:1.5rem">
        <div class="ver-fgroup">
            <label>Archivos PDF del Registro (sin emitir)</label>
            <input type="file" id="ver-archivo" accept=".pdf" multiple>
            <span class="ver-hint">Podés seleccionar uno o varios archivos a la vez.</span>
        </div>
        <div>
            <button type="button" id="btn-verificar" class="gapi-btn-primario" onclick="iniciarVerificacion()" disabled>
                Verificar
            </button>
            <span id="ver-estado" class="ver-estado"></span>
        </div>
    </div>

    <!-- Resultado -->
    <?php if ($resultado !== null): ?>

    <?php
    $conflictos    = $resultado['conflictos'];
    $totalAlumnos  = $resultado['total_alumnos'];
    $totalAnots    = $resultado['total_anots'];

    $tiposAbrev = [
        'ausencia'               => 'A',
        'ausencia_justificada'   => 'AJ',
        'ausencia_injustificada' => 'AI',
        'ausencia_comunicada'    => 'AC',
        'llegada_tardia'         => 'LT',
        'responsabilidad'        => 'R',
        'integracion'            => 'I',
        'observacion'            => 'O',
        'entrevista'             => 'E',
    ];
    $tiposNom = [
        'ausencia'               => 'Ausencia',
        'ausencia_justificada'   => 'Ausencia justificada',
        'ausencia_injustificada' => 'Ausencia injustificada',
        'ausencia_comunicada'    => 'Ausencia comunicada',
        'llegada_tardia'         => 'Llegada tardía',
        'responsabilidad'        => 'Responsabilidad',
        'integracion'            => 'Integración',
        'observacion'            => 'Observación',
        'entrevista'             => 'Entrevista',
    ];
    $ausenciasTipos = ['ausencia', 'ausencia_justificada', 'ausencia_injustificada', 'ausencia_comunicada'];
    ?>

    <div class="ver-resumen">
        <span><strong><?= $totalAlumnos ?></strong> alumnos</span>
        <span><strong><?= $totalAnots ?></strong> anotaciones</span>
        <span><strong><?= count($conflictos) ?></strong> conflicto<?= count($conflictos) !== 1 ? 's' : '' ?></span>
    </div>

    <?php if (empty($conflictos)): ?>
    <div class="ver-ok">
        <svg width="18" height="18" fill="none" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/>
            <path d="M7 12l3.5 3.5L17 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Sin inconsistencias — no hay fechas con ausencia y otro tipo de anotación simultáneos.
    </div>

    <?php else: ?>
    <div class="conf-titulo">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24">
            <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="1.8"/>
            <line x1="12" y1="9" x2="12" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            <line x1="12" y1="17" x2="12.01" y2="17" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
        </svg>
        <?= count($conflictos) ?> conflicto<?= count($conflictos) !== 1 ? 's' : '' ?> detectado<?= count($conflictos) !== 1 ? 's' : '' ?>
    </div>

    <?php foreach ($conflictos as $conf): ?>
    <div class="conf-bloque">
        <div class="conf-header">
            <span class="conf-nombre"><?= htmlspecialchars($conf['nombre']) ?></span>
            <span class="conf-fecha"><?= (new DateTime($conf['fecha']))->format('d/m/Y') ?></span>
        </div>
        <div class="conf-anots">
            <?php foreach ($conf['anotaciones'] as $an): ?>
            <?php
                $esAus   = in_array($an['tipo'], $ausenciasTipos);
                $abrev   = $tiposAbrev[$an['tipo']] ?? '?';
                $nombre  = $tiposNom[$an['tipo']] ?? $an['tipo'];
                $clase   = $esAus ? 'es-ausencia' : 'es-otro';
            ?>
            <div class="conf-an <?= $clase ?>">
                <span class="conf-an-tipo" title="<?= htmlspecialchars($nombre) ?>"><?= $abrev ?></span>
                <span class="conf-an-texto"><?= htmlspecialchars($an['texto'] ?: $nombre) ?></span>
            </div>
            <?php endforeach; ?>
            <div class="conf-warning">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" style="margin-top:1px;flex-shrink:0">
                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="2"/>
                </svg>
                Ausencia y otra anotación en la misma fecha — revisá si corresponde.
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

    <?php endif; ?>
</main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js"></script>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.worker.min.js';

document.getElementById('ver-archivo').addEventListener('change', function() {
    document.getElementById('btn-verificar').disabled = this.files.length === 0;
});

async function extraerLineasPdf(file) {
    var buf  = await file.arrayBuffer();
    var pdf  = await pdfjsLib.getDocument({ data: buf }).promise;
    var todo = [];
    for (var p = 1; p <= pdf.numPages; p++) {
        var page    = await pdf.getPage(p);
        var content = await page.getTextContent();
        var items   = content.items.slice().sort(function(a, b) {
            var dy = Math.round((b.transform[5] - a.transform[5]) / 3);
            return dy !== 0 ? dy : a.transform[4] - b.transform[4];
        });
        var lastY = null;
        items.forEach(function(item) {
            var y = Math.round(item.transform[5] / 3);
            if (lastY !== null && Math.abs(y - lastY) > 1) todo.push('');
            todo.push(item.str);
            lastY = y;
        });
        todo.push('');
    }
    return todo;
}

async function iniciarVerificacion() {
    var files = document.getElementById('ver-archivo').files;
    if (!files.length) return;

    var btn    = document.getElementById('btn-verificar');
    var estado = document.getElementById('ver-estado');
    btn.disabled = true;

    var todasLineas = [];
    for (var i = 0; i < files.length; i++) {
        estado.textContent = files.length > 1
            ? 'Leyendo archivo ' + (i + 1) + ' de ' + files.length + '…'
            : 'Leyendo PDF…';
        var lineas = await extraerLineasPdf(files[i]);
        if (i > 0) todasLineas.push('');
        todasLineas = todasLineas.concat(lineas);
    }

    estado.textContent = 'Analizando…';

    var form  = document.createElement('form');
    form.method = 'post';
    form.action = '/registros/verificacion/procesar';
    var inp   = document.createElement('input');
    inp.type  = 'hidden';
    inp.name  = 'texto_extraido';
    inp.value = todasLineas.join('\n');
    form.appendChild(inp);
    document.body.appendChild(form);
    form.submit();
}
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
