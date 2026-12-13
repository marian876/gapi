<?php
$titulo = 'Importar ADiversidad';
$css = <<<'CSS'
.import-wrap { max-width:860px; }

/* Tarjeta de carga */
.ver-card {
    background:var(--fondo); border:1px solid var(--borde); border-radius:12px;
    padding:1.4rem 1.5rem; display:flex; flex-direction:column; gap:1rem;
    margin-bottom:1.5rem;
}
.ver-fgroup { display:flex; flex-direction:column; gap:.28rem; }
.ver-fgroup label { font-size:.78rem; color:var(--texto-3); font-weight:500; }
.ver-fgroup input[type=file] {
    padding:.42rem .65rem; border:1px solid var(--borde); border-radius:8px;
    font-size:.87rem; background:var(--fondo); color:var(--texto-1);
    width:100%; box-sizing:border-box; cursor:pointer;
}
.ver-hint { font-size:.75rem; color:var(--texto-3); margin:-.1rem 0 0; line-height:1.4; }

/* Preview table */
.preview-header {
    display:flex; align-items:center; justify-content:space-between;
    margin-bottom:.85rem; flex-wrap:wrap; gap:.5rem;
}
.preview-count { font-size:.82rem; color:var(--texto-3); }
.preview-table {
    width:100%; border-collapse:collapse; font-size:.82rem;
}
.preview-table th {
    background:var(--fondo); border:1px solid var(--borde);
    padding:.45rem .65rem; text-align:left;
    font-size:.74rem; font-weight:700; color:var(--texto-3);
    text-transform:uppercase; letter-spacing:.03em;
}
.preview-table td {
    border:1px solid var(--borde); padding:.4rem .6rem;
    vertical-align:top;
}
.preview-table input[type=text], .preview-table textarea {
    width:100%; box-sizing:border-box;
    border:none; background:transparent;
    font-size:.82rem; font-family:inherit; color:var(--texto);
    padding:0; resize:none;
}
.preview-table textarea { min-height:60px; line-height:1.4; }
.preview-table input[type=text]:focus,
.preview-table textarea:focus { outline:1px solid var(--primario); border-radius:3px; }
.preview-table input[type=number] {
    width:55px; border:none; background:transparent;
    font-size:.82rem; font-family:inherit; text-align:center;
}
.preview-table input[type=number]:focus { outline:1px solid var(--primario); border-radius:3px; }
.col-grado   { width:65px; }
.col-sec     { width:55px; }
.col-nombre  { width:180px; }
.col-recom   { }
.col-del     { width:36px; text-align:center; }
.btn-del-row {
    background:none; border:none; cursor:pointer; color:var(--texto-3);
    padding:.2rem; border-radius:4px; display:inline-flex; align-items:center;
    transition:color .12s;
}
.btn-del-row:hover { color:var(--peligro); }

/* Flash */
.flash { padding:.6rem 1rem; border-radius:8px; margin-bottom:1rem; font-size:.85rem; }
.flash-ok    { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
.flash-error { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
CSS;
$mainClase = 'import-wrap';
require __DIR__ . '/../layouts/cabecera.php';
?>
<a href="/adiversidad" style="display:inline-flex; align-items:center; gap:.3rem; font-size:.8rem; color:var(--texto-3); text-decoration:none; margin-bottom:.9rem;">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        ADiversidad
    </a>

    <div class="pagina-header" style="margin-bottom:1.2rem">
        <h2>Importar ADiversidad</h2>
    </div>

    <?php if ($flash): ?>
    <div class="flash flash-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <?php if (!$preview): ?>
    <!-- ── Formulario de carga ── -->
    <form id="form-importar" method="post" action="/adiversidad/importar/procesar">
        <input type="hidden" name="texto_extraido" id="texto-extraido" value="">
        <div class="ver-card">
            <div class="ver-fgroup">
                <label>Archivos PDF de Atención a la Diversidad</label>
                <input type="file" id="pdf-input" accept=".pdf" multiple
                       onchange="habilitarBtn(this)">
                <span class="ver-hint">Podés seleccionar uno o varios archivos a la vez.</span>
            </div>
            <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
                <button type="submit" id="btn-procesar" class="gapi-btn-primario" disabled>
                    Procesar PDF
                </button>
                <span id="adiv-estado" style="font-size:.8rem;color:var(--texto-3);display:none;"></span>
            </div>
        </div>
    </form>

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
                // Fix font ligature encoding: "<" = "ti", uppercase J mid-word = "tí"
                linea = linea.replace(/([a-záéíóúüñA-ZÁÉÍÓÚÜÑ])<([a-záéíóúüñA-ZÁÉÍÓÚÜÑ])/g, '$1ti$2');
                linea = linea.replace(/(^|\s)<([a-záéíóúüñ])/g, '$1ti$2');
                linea = linea.replace(/([a-záéíóúüñ])J([a-záéíóúüñ])/g, '$1tí$2');
                if (linea) lineas.push(linea);
            });
    }
    return lineas;
}

document.getElementById('form-importar').addEventListener('submit', async function(e) {
    var files = document.getElementById('pdf-input').files;
    if (!files.length) { alert('Seleccioná al menos un archivo PDF.'); e.preventDefault(); return; }

    e.preventDefault();
    var btn    = document.getElementById('btn-procesar');
    var estado = document.getElementById('adiv-estado');
    btn.disabled         = true;
    estado.style.display = 'inline';

    try {
        var todasLineas = [];
        for (var i = 0; i < files.length; i++) {
            estado.textContent = files.length > 1
                ? 'Leyendo archivo ' + (i + 1) + ' de ' + files.length + '…'
                : 'Leyendo PDF…';
            var lineas = await extraerLineasPdf(files[i]);
            if (i > 0) todasLineas.push('');
            todasLineas = todasLineas.concat(lineas);
        }
        document.getElementById('texto-extraido').value = todasLineas.join('\n');
        estado.textContent = 'Enviando…';
        this.submit();
    } catch (err) {
        btn.disabled         = false;
        estado.style.display = 'none';
        alert('No se pudo leer el PDF: ' + err.message);
    }
});
</script>

    <?php else: ?>
    <!-- ── Preview de alumnos parseados ── -->
    <?php $estudiantes = $preview['estudiantes']; ?>
    <form method="post" action="/adiversidad/importar/confirmar" id="form-confirmar">

        <div class="preview-header">
            <div>
                <strong><?= count($estudiantes) ?> alumnos encontrados</strong>
                <span class="preview-count"> — Podés editar antes de confirmar.</span>
            </div>
            <div style="display:flex; gap:.5rem;">
                <a href="/adiversidad/importar" style="font-size:.82rem; color:var(--texto-3); text-decoration:none;">✕ Cancelar</a>
                <button type="submit" class="btn-primario">Confirmar importación</button>
            </div>
        </div>

        <div style="overflow-x:auto;">
        <table class="preview-table" id="tabla-preview">
            <thead>
                <tr>
                    <th class="col-grado">Grado</th>
                    <th class="col-sec">Sec.</th>
                    <th class="col-nombre">Nombre</th>
                    <th class="col-recom">Recomendaciones</th>
                    <th class="col-del"></th>
                </tr>
            </thead>
            <tbody id="tbody">
            <?php foreach ($estudiantes as $i => $est): ?>
            <tr>
                <td class="col-grado">
                    <input type="number" name="grado[]" value="<?= (int)$est['grado'] ?>" min="1" max="9" required>
                </td>
                <td class="col-sec">
                    <input type="text" name="seccion[]" value="<?= htmlspecialchars($est['seccion']) ?>" maxlength="15" required style="text-transform:uppercase;">
                </td>
                <td class="col-nombre">
                    <input type="text" name="nombre[]" value="<?= htmlspecialchars($est['nombre']) ?>" required>
                </td>
                <td class="col-recom">
                    <textarea name="recomendaciones[]" rows="4"><?= htmlspecialchars($est['recomendaciones']) ?></textarea>
                </td>
                <td class="col-del">
                    <button type="button" class="btn-del-row" onclick="eliminarFila(this)" title="Quitar este alumno">
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:.5rem; margin-top:1rem;">
            <a href="/adiversidad/importar" style="font-size:.82rem; color:var(--texto-3); text-decoration:none;">✕ Cancelar</a>
            <button type="submit" class="btn-primario">Confirmar importación</button>
        </div>
    </form>
    <?php endif; ?>

</main>
</div>

<script>
function habilitarBtn(input) {
    document.getElementById('btn-procesar').disabled = input.files.length === 0;
}

function eliminarFila(btn) {
    btn.closest('tr').remove();
}
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
