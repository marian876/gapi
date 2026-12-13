<?php
$nombreCorto = seccionCorta($curso['grado_nombre'], $curso['seccion'], $curso['especialidad_nombre'] ?? null);
$titulo = (htmlspecialchars($nombreCorto)) . ' — Alumnos';
$css = <<<'CSS'
.modal-fondo { display:none; }
.modal-fondo.visible { display:flex; }
.modal-title { font-size:.95rem; font-weight:700; margin:0; }
.modal-btns  { display:flex; justify-content:flex-end; gap:.5rem; margin-top:.2rem; }
.fgroup { display:flex; flex-direction:column; gap:.28rem; }
.fgroup label { font-size:.77rem; color:var(--texto-3); font-weight:500; }
.fgroup input[type=text],
.fgroup input[type=email],
.fgroup input[type=file] {
    padding:.42rem .65rem; border:1px solid var(--borde); border-radius:8px;
    font-size:.87rem; font-family:inherit; color:var(--texto); background:#fff;
    width:100%; box-sizing:border-box; transition:border-color .15s;
}
.fgroup input[type=file]  { padding:.36rem .5rem; cursor:pointer; }
.fgroup input[type=text]:focus,
.fgroup input[type=email]:focus { outline:none; border-color:var(--primario); }
.hint { font-size:.75rem; color:var(--texto-3); line-height:1.5; margin:0; }

.nr-set   { color:var(--texto); }
.nr-empty { color:var(--texto-3); font-style:italic; font-size:.8rem; }

.th-al { padding:.5rem .75rem; text-align:left; font-size:.75rem; font-weight:600; color:var(--texto-3); }
.td-al { padding:.42rem .75rem; }
CSS;
$mainAttr = 'style="max-width:860px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <div>
            <h2><?= htmlspecialchars($nombreCorto) ?></h2>
            <p style="color:var(--texto-3);font-size:.875rem;margin:.1rem 0 0">
                <?= count($alumnos) ?> alumno<?= count($alumnos) !== 1 ? 's' : '' ?> registrado<?= count($alumnos) !== 1 ? 's' : '' ?>
            </p>
        </div>
        <div style="display:flex;gap:.45rem;align-items:center;flex-wrap:wrap">
            <button type="button" onclick="abrirModal('modal-csv')"
                    class="gapi-btn-secundario" style="font-size:.82rem;display:inline-flex;align-items:center;gap:.35rem">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M3 9h18M9 3v18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                Importar CSV Teams
            </button>
            <button type="button" onclick="abrirModal('modal-pdf')"
                    class="gapi-btn-secundario" style="font-size:.82rem;display:inline-flex;align-items:center;gap:.35rem">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Importar PDF Registro
            </button>
            <a href="/alumnos?anio_id=<?= $anioId ?>" class="gapi-btn-secundario" style="font-size:.82rem">← Volver</a>
        </div>
    </div>

    <?php if (empty($alumnos)): ?>
    <div class="card" style="text-align:center;padding:2rem;color:var(--texto-3)">
        <p>No hay alumnos registrados aún.</p>
        <p style="font-size:.83rem">Usá <strong>Importar CSV Teams</strong> para cargar la lista.</p>
    </div>
    <?php else: ?>
    <div class="card" style="padding:0;overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:.875rem;min-width:600px">
            <thead>
                <tr style="background:var(--fondo);border-bottom:1px solid var(--borde)">
                    <th class="th-al" style="width:2rem">#</th>
                    <th class="th-al">
                        Nombre Teams
                        <span style="font-weight:400;color:var(--texto-3);font-size:.68rem;display:block;margin-top:.05rem">desde CSV</span>
                    </th>
                    <th class="th-al" style="color:var(--primario)">
                        Nombre Registro
                        <span style="font-weight:400;color:var(--texto-3);font-size:.68rem;display:block;margin-top:.05rem">desde PDF oficial</span>
                    </th>
                    <th class="th-al">Correo</th>
                    <th style="padding:.5rem .5rem;width:70px"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alumnos as $i => $a): ?>
                <tr style="border-top:1px solid var(--borde)">
                    <td class="td-al" style="color:var(--texto-3);font-size:.78rem"><?= $i + 1 ?></td>
                    <td class="td-al" style="font-weight:500"><?= htmlspecialchars($a['nombre_completo']) ?></td>
                    <td class="td-al">
                        <?php if (!empty($a['nombre_registro'])): ?>
                        <span class="nr-set"><?= htmlspecialchars($a['nombre_registro']) ?></span>
                        <?php else: ?>
                        <span class="nr-empty">— no cargado —</span>
                        <?php endif; ?>
                    </td>
                    <td class="td-al" style="color:var(--texto-3);font-size:.82rem"><?= htmlspecialchars($a['email']) ?></td>
                    <td style="padding:.42rem .5rem;text-align:right">
                        <div style="display:inline-flex;gap:.3rem;align-items:center">
                            <button type="button" class="btn-icono" title="Editar" style="width:26px;height:26px"
                                    onclick="abrirEditar(<?= $a['id'] ?>,<?= htmlspecialchars(json_encode($a['nombre_completo']),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($a['nombre_registro'] ?? ''),ENT_QUOTES) ?>,<?= htmlspecialchars(json_encode($a['email']),ENT_QUOTES) ?>)">
                                <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                            <form method="POST" action="/alumnos/eliminar"
                                  onsubmit="return confirm('¿Eliminar a <?= htmlspecialchars(addslashes($a['nombre_completo'])) ?>?')">
                                <input type="hidden" name="alumno_id" value="<?= $a['id'] ?>">
                                <input type="hidden" name="curso_id"  value="<?= $curso['id'] ?>">
                                <input type="hidden" name="anio_id"   value="<?= $anioId ?>">
                                <button type="submit" class="btn-icono icono-peligro" title="Eliminar" style="width:26px;height:26px">
                                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

</main>
</div>

<!-- ══ MODAL: Importar CSV Teams ══ -->
<div id="modal-csv" class="modal-fondo">
<div class="modal-caja" style="display:flex;flex-direction:column;gap:.85rem">
    <p class="modal-title">Importar CSV Teams</p>
    <p class="hint">
        CSV exportado desde Teams. Se leen las columnas <strong>First Name</strong>,
        <strong>Last Name</strong> y <strong>Email Address</strong>.
        Los alumnos existentes se actualizan; los nuevos se agregan.
    </p>
    <form method="POST" action="/alumnos/importar" enctype="multipart/form-data"
          style="display:flex;flex-direction:column;gap:.75rem">
        <input type="hidden" name="curso_id" value="<?= $curso['id'] ?>">
        <input type="hidden" name="anio_id"  value="<?= $anioId ?>">
        <div class="fgroup">
            <label for="csv-file">Archivo CSV</label>
            <input type="file" id="csv-file" name="csv" accept=".csv,.txt" required>
        </div>
        <div class="modal-btns">
            <button type="button" class="gapi-btn-secundario" onclick="cerrarModal('modal-csv')">Cancelar</button>
            <button type="submit" class="gapi-btn-primario">Importar</button>
        </div>
    </form>
</div>
</div>

<!-- ══ MODAL: Importar PDF Registro ══ -->
<div id="modal-pdf" class="modal-fondo">
<div class="modal-caja" style="display:flex;flex-direction:column;gap:.85rem">
    <p class="modal-title">Importar PDF Registro</p>
    <p class="hint">
        PDF del Registro oficial del colegio. Se extraen los nombres de los alumnos y se guardan
        como <strong>Nombre Registro</strong>. Solo actualiza alumnos que aún no tienen ese campo cargado.
    </p>
    <form id="form-pdf-reg" method="POST" action="/alumnos/importar-pdf-registro"
          style="display:flex;flex-direction:column;gap:.75rem">
        <input type="hidden" name="curso_id"        value="<?= $curso['id'] ?>">
        <input type="hidden" name="anio_id"         value="<?= $anioId ?>">
        <input type="hidden" name="texto_extraido"  id="pdf-reg-texto"  value="">
        <div class="fgroup">
            <label for="pdf-reg-file">Archivo PDF</label>
            <input type="file" id="pdf-reg-file" accept=".pdf" required>
        </div>
        <div class="modal-btns">
            <span id="pdf-reg-estado" style="font-size:.8rem;color:var(--texto-3);display:none;align-self:center;margin-right:auto"></span>
            <button type="button" class="gapi-btn-secundario" onclick="cerrarModal('modal-pdf')">Cancelar</button>
            <button type="submit" id="pdf-reg-btn" class="gapi-btn-primario">Procesar PDF</button>
        </div>
    </form>
</div>
</div>

<!-- ══ MODAL: Editar alumno ══ -->
<div id="modal-editar" class="modal-fondo">
<div class="modal-caja" style="display:flex;flex-direction:column;gap:.85rem">
    <p class="modal-title">Editar alumno</p>
    <form method="POST" action="/alumnos/editar"
          style="display:flex;flex-direction:column;gap:.75rem">
        <input type="hidden" name="alumno_id" id="ed-id">
        <input type="hidden" name="curso_id"  value="<?= $curso['id'] ?>">
        <input type="hidden" name="anio_id"   value="<?= $anioId ?>">
        <div class="fgroup">
            <label for="ed-nombre-completo">Nombre Teams</label>
            <input type="text" id="ed-nombre-completo" name="nombre_completo" required
                   placeholder="Apellido, Nombre">
        </div>
        <div class="fgroup">
            <label for="ed-nombre-registro">Nombre Registro oficial</label>
            <input type="text" id="ed-nombre-registro" name="nombre_registro"
                   placeholder="Tal como aparece en el PDF del Registro">
        </div>
        <div class="fgroup">
            <label for="ed-email">Correo</label>
            <input type="email" id="ed-email" name="email" placeholder="alumno@colegio.com">
        </div>
        <div class="modal-btns">
            <button type="button" class="gapi-btn-secundario" onclick="cerrarModal('modal-editar')">Cancelar</button>
            <button type="submit" class="gapi-btn-primario">Guardar</button>
        </div>
    </form>
</div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.min.js" crossorigin="anonymous"></script>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc =
    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.4.120/pdf.worker.min.js';

function abrirModal(id) { document.getElementById(id).classList.add('visible'); }
function cerrarModal(id) { document.getElementById(id).classList.remove('visible'); }

document.querySelectorAll('.modal-fondo').forEach(function(m) {
    m.addEventListener('click', function(e) { if (e.target === this) cerrarModal(this.id); });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-fondo.visible').forEach(function(m) { cerrarModal(m.id); });
    }
});

function abrirEditar(id, nombreCompleto, nombreRegistro, email) {
    document.getElementById('ed-id').value              = id;
    document.getElementById('ed-nombre-completo').value = nombreCompleto;
    document.getElementById('ed-nombre-registro').value = nombreRegistro || '';
    document.getElementById('ed-email').value           = email || '';
    abrirModal('modal-editar');
}

// PDF.js — extrae texto y envía al servidor
document.getElementById('form-pdf-reg').addEventListener('submit', async function(e) {
    var file = document.getElementById('pdf-reg-file').files[0];
    if (!file) return;
    e.preventDefault();

    var btn    = document.getElementById('pdf-reg-btn');
    var estado = document.getElementById('pdf-reg-estado');
    btn.disabled         = true;
    estado.style.display = 'inline';
    estado.textContent   = 'Leyendo PDF…';

    try {
        var buf  = await file.arrayBuffer();
        var pdf  = await pdfjsLib.getDocument({ data: buf }).promise;
        var lineas = [];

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
                        .join(' ').trim();
                    if (linea) lineas.push(linea);
                });
        }

        document.getElementById('pdf-reg-texto').value = lineas.join('\n');
        estado.textContent = 'Enviando…';
        this.submit();
    } catch (err) {
        btn.disabled         = false;
        estado.style.display = 'none';
        alert('No se pudo leer el PDF: ' + err.message);
    }
});
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
