<?php
function fmtFecha(string $f): string {
    $d = \DateTime::createFromFormat('Y-m-d', $f);
    return $d ? $d->format('d/m/Y') : $f;
}
$titulo = 'Fechas — Registro anecdótico';
$css = <<<'CSS'
.ra-table { width:100%; border-collapse:collapse; max-width:560px; }
    .ra-table th {
        text-align:left; font-size:.73rem; font-weight:600; color:var(--texto-3);
        text-transform:uppercase; letter-spacing:.05em;
        padding:.45rem .75rem; border-bottom:2px solid var(--borde);
    }
    .ra-table td { padding:.6rem .75rem; border-bottom:1px solid var(--borde); font-size:.87rem; vertical-align:middle; }
    .ra-table tbody tr:last-child td { border-bottom:none; }
    .ra-table tbody tr:hover td { background:#f8fafc; }

    .ra-num-badge {
        display:inline-block; font-size:.72rem; font-weight:700;
        background:var(--primario); color:#fff;
        padding:.1rem .5rem; border-radius:20px; min-width:1.8rem; text-align:center;
    }
    .etapa-badge {
        font-size:.72rem; font-weight:600; padding:.15rem .55rem; border-radius:20px;
        background:#eff6ff; color:#1d4ed8;
    }

    .ra-acciones { display:flex; gap:.35rem; }
    .btn-icono {
        width:30px; height:30px; border-radius:7px; border:1px solid var(--borde);
        background:#fff; cursor:pointer; display:inline-flex; align-items:center;
        justify-content:center; color:var(--texto-3); transition:background .1s, color .1s, border-color .1s;
        padding:0;
    }
    .btn-icono:hover                { background:#f1f5f9; color:var(--texto); border-color:#94a3b8; }
    .btn-icono.eliminar             { color:#dc2626; border-color:#fecaca; }
    .btn-icono.eliminar:hover       { background:#fee2e2; border-color:#dc2626; }

    .flash-ok, .flash-error { max-width:560px; }

    /* Modal */
    .modal-fondo { display:none; }
    .modal-fondo.visible { display:flex; }
    #ra-modal-title { font-size:.95rem; font-weight:700; margin:0; }
    .ra-modal-form-grid { display:grid; grid-template-columns:1fr 1fr; gap:.85rem; }
    .ra-modal-form-grid.full { grid-template-columns:1fr; }
    .ra-fgroup { display:flex; flex-direction:column; gap:.3rem; }
    .ra-fgroup label { font-size:.78rem; color:var(--texto-3); font-weight:500; }
    .ra-fgroup select,
    .ra-fgroup input[type=date] {
        padding:.45rem .65rem; border:1px solid var(--borde); border-radius:8px;
        font-size:.87rem; font-family:inherit; color:var(--texto);
        background:#fff; transition:border-color .15s; width:100%; box-sizing:border-box;
    }
    .ra-fgroup select:focus,
    .ra-fgroup input[type=date]:focus { outline:none; border-color:var(--primario); }
    .ra-modal-btns { display:flex; justify-content:flex-end; gap:.5rem; }
    .ra-vacia { font-size:.87rem; color:var(--texto-3); padding:.5rem 0; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.2rem; max-width:560px;">
        <h2 style="font-size:1.05rem; font-weight:700; margin:0;">
            Registro anecdótico <span style="font-weight:400; color:var(--texto-3); font-size:.88rem;">— Fechas</span>
        </h2>
        <button class="gapi-btn-primario" style="font-size:.83rem" onclick="abrirModal()">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" style="flex-shrink:0"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            Agregar
        </button>
    </div>

    <?php if ($flash): ?>
    <div class="flash-<?= $flash['tipo'] === 'ok' ? 'ok' : 'error' ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <?php if (empty($periodos)): ?>
        <p class="ra-vacia">Todavía no hay registros cargados para el año en curso.</p>
    <?php else: ?>
    <table class="ra-table">
        <thead>
            <tr>
                <th>N°</th>
                <th>Etapa</th>
                <th>Inicio</th>
                <th>Fin</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($periodos as $p): ?>
        <tr>
            <td><span class="ra-num-badge"><?= (int)$p['numero'] ?></span></td>
            <td><span class="etapa-badge"><?= (int)$p['etapa'] === 2 ? '2da Etapa' : '1ra Etapa' ?></span></td>
            <td><?= fmtFecha($p['fecha_inicio']) ?></td>
            <td><?= fmtFecha($p['fecha_fin']) ?></td>
            <td>
                <div class="ra-acciones">
                    <button type="button" class="btn-icono" title="Editar"
                            onclick="editarModal(<?= (int)$p['id'] ?>, <?= (int)$p['etapa'] ?>, '<?= $p['fecha_inicio'] ?>', '<?= $p['fecha_fin'] ?>')">
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <form method="post" action="/registros/datos/eliminar" style="display:inline"
                          onsubmit="return confirm('¿Eliminar Registro <?= (int)$p['numero'] ?>?')">
                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="btn-icono eliminar" title="Eliminar">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M19 6l-1 14H6L5 6M10 11v6M14 11v6M9 6V4h6v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

</main>
</div>

<!-- Modal agregar / editar -->
<div id="ra-modal" class="modal-fondo">
    <div class="modal-caja" style="display:flex;flex-direction:column;gap:1rem">
        <p id="ra-modal-title">Agregar registro</p>
        <form method="post" action="/registros/datos/guardar" id="ra-form">
            <input type="hidden" name="id" id="ra-id" value="0">
            <div class="ra-fgroup" style="margin-bottom:.1rem">
                <label for="ra-etapa">Etapa</label>
                <select id="ra-etapa" name="etapa">
                    <option value="1">1ra Etapa</option>
                    <option value="2">2da Etapa</option>
                </select>
            </div>
            <div class="ra-modal-form-grid" style="margin-top:.85rem">
                <div class="ra-fgroup">
                    <label for="ra-inicio">Fecha de inicio</label>
                    <input type="date" id="ra-inicio" name="fecha_inicio" required>
                </div>
                <div class="ra-fgroup">
                    <label for="ra-fin">Fecha de fin</label>
                    <input type="date" id="ra-fin" name="fecha_fin" required>
                </div>
            </div>
            <div class="ra-modal-btns" style="margin-top:.5rem">
                <button type="button" class="gapi-btn-secundario" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="gapi-btn-primario" id="ra-submit-btn">Agregar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirModal() {
    document.getElementById('ra-modal-title').textContent = 'Agregar registro';
    document.getElementById('ra-submit-btn').textContent  = 'Agregar';
    document.getElementById('ra-id').value       = '0';
    document.getElementById('ra-etapa').value    = '1';
    document.getElementById('ra-inicio').value   = '';
    document.getElementById('ra-fin').value      = '';
    document.getElementById('ra-modal').classList.add('visible');
}
function editarModal(id, etapa, inicio, fin) {
    document.getElementById('ra-modal-title').textContent = 'Editar registro';
    document.getElementById('ra-submit-btn').textContent  = 'Guardar cambios';
    document.getElementById('ra-id').value     = id;
    document.getElementById('ra-etapa').value  = etapa;
    document.getElementById('ra-inicio').value = inicio;
    document.getElementById('ra-fin').value    = fin;
    document.getElementById('ra-modal').classList.add('visible');
}
function cerrarModal() {
    document.getElementById('ra-modal').classList.remove('visible');
}
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') cerrarModal(); });
document.getElementById('ra-modal').addEventListener('click', function(e) { if (e.target === this) cerrarModal(); });
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
