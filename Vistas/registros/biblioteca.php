<?php
$categorias = [
    ['key' => 'responsabilidad_0', 'tipo' => 'responsabilidad', 'signo' => 0,
     'label' => 'Responsabilidad', 'sub' => 'Negativa', 'cls' => 'negativo'],
    ['key' => 'responsabilidad_1', 'tipo' => 'responsabilidad', 'signo' => 1,
     'label' => 'Responsabilidad', 'sub' => 'Positiva', 'cls' => 'positivo'],
    ['key' => 'integracion_0',     'tipo' => 'integracion',     'signo' => 0,
     'label' => 'Integración',     'sub' => 'Negativa', 'cls' => 'negativo'],
    ['key' => 'integracion_1',     'tipo' => 'integracion',     'signo' => 1,
     'label' => 'Integración',     'sub' => 'Positiva', 'cls' => 'positivo'],
];
$titulo = 'Biblioteca — Registro anecdótico';
$css = <<<'CSS'
/* Tarjetas a todo el ancho, una debajo de otra */
    .bib-grid {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .bib-card {
        border: 1px solid var(--borde);
        border-radius: 12px;
        overflow: hidden;
        background: #fff;
    }
    .bib-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: .65rem 1rem;
        border-bottom: 1px solid var(--borde);
        gap: .5rem;
    }
    .bib-card-titulo {
        display: flex;
        align-items: center;
        gap: .45rem;
        font-size: .83rem;
        font-weight: 700;
        color: var(--texto);
        cursor: pointer;
        user-select: none;
    }
    .bib-chevron { transition: transform .15s; color: var(--texto-3); flex-shrink: 0; margin-right: .1rem; }
    .bib-card.colapsada .bib-chevron { transform: rotate(-90deg); }
    .bib-card.colapsada .bib-lista,
    .bib-card.colapsada .bib-vacia,
    .bib-card.colapsada .bib-agregar { display: none; }
    .bib-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .7rem;
        font-weight: 700;
        min-width: 1.5rem;
        height: 1.5rem;
        border-radius: 20px;
        padding: 0 .4rem;
    }
    .bib-badge.positivo { background: #dcfce7; color: #15803d; }
    .bib-badge.negativo { background: #fee2e2; color: #b91c1c; }

    .bib-dot {
        width: 10px; height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
    }
    .bib-dot.positivo { background: #22c55e; }
    .bib-dot.negativo { background: #ef4444; }

    .bib-card-acciones {
        display: flex;
        align-items: center;
        gap: .35rem;
    }
    .bib-exportar {
        font-size: .73rem;
        color: var(--texto-3);
        border: 1px solid var(--borde);
        border-radius: 7px;
        padding: .25rem .55rem;
        background: #fff;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        cursor: pointer;
        transition: background .1s, border-color .1s;
    }
    .bib-exportar:hover { background: #f1f5f9; border-color: #94a3b8; color: var(--texto); }

    .bib-lista {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .bib-item {
        display: flex;
        align-items: flex-start;
        gap: .5rem;
        padding: .6rem 1rem;
        border-bottom: 1px solid var(--borde);
        font-size: .85rem;
        color: var(--texto);
    }
    .bib-item:last-child { border-bottom: none; }
    .bib-item-texto {
        flex: 1;
        line-height: 1.5;
        word-break: break-word;
    }
    .bib-item-btns {
        display: flex;
        gap: .25rem;
        flex-shrink: 0;
        padding-top: .05rem;
    }
    .btn-icono {
        width: 28px; height: 28px;
        border-radius: 7px;
        border: 1px solid var(--borde);
        background: #fff;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: var(--texto-3);
        transition: background .1s, color .1s, border-color .1s;
        padding: 0;
    }
    .btn-icono:hover              { background: #f1f5f9; color: var(--texto); border-color: #94a3b8; }
    .btn-icono.eliminar           { color: #dc2626; border-color: #fecaca; }
    .btn-icono.eliminar:hover     { background: #fee2e2; border-color: #dc2626; }
    .btn-icono.copiar.copiado     { color: #15803d; border-color: #86efac; background: #f0fdf4; }

    .bib-vacia {
        padding: 1.2rem 1rem;
        font-size: .83rem;
        color: var(--texto-3);
        text-align: center;
    }
    .bib-agregar {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: .55rem 1rem;
        border-top: 1px dashed var(--borde);
        background: #fafafa;
        cursor: pointer;
        border: none;
        border-top: 1px dashed var(--borde);
        width: 100%;
        font-size: .8rem;
        color: var(--texto-3);
        gap: .35rem;
        transition: background .1s, color .1s;
        font-family: inherit;
    }
    .bib-agregar:hover { background: #f1f5f9; color: var(--primario); }

    /* Modal */
    .modal-fondo { display: none; }
    .modal-fondo.visible { display: flex; }
    .bib-fgroup { display: flex; flex-direction: column; gap: .3rem; }
    .bib-fgroup label { font-size: .78rem; color: var(--texto-3); font-weight: 500; }
    .bib-fgroup textarea,
    .bib-fgroup select {
        padding: .45rem .65rem;
        border: 1px solid var(--borde);
        border-radius: 8px;
        font-size: .87rem;
        font-family: inherit;
        color: var(--texto);
        background: #fff;
        resize: vertical;
        min-height: 80px;
        box-sizing: border-box;
        width: 100%;
        transition: border-color .15s;
    }
    .bib-fgroup textarea:focus,
    .bib-fgroup select:focus { outline: none; border-color: var(--primario); }
    .bib-modal-btns { display: flex; justify-content: flex-end; gap: .5rem; margin-top: .5rem; }

    /* Esta vista aprovecha todo el ancho de la pantalla */
    main.contenedor { max-width: none; }

    .bib-top-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1.2rem;
        flex-wrap: wrap;
        gap: .5rem;
    }

    .sincronizar-btn {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        font-size: .82rem;
        padding: .4rem .85rem;
        border-radius: 8px;
        border: 1px solid var(--borde);
        background: #fff;
        color: var(--texto-3);
        cursor: pointer;
        font-family: inherit;
        transition: background .1s, border-color .1s, color .1s;
    }
    .sincronizar-btn:hover { background: #f1f5f9; border-color: #94a3b8; color: var(--texto); }
    .bib-sync-periodo {
        font-size: .82rem; padding: .4rem .6rem;
        border: 1px solid var(--borde); border-radius: 8px; background: #fff; color: var(--texto);
    }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<div class="bib-top-bar">
        <h2 style="font-size:1.05rem; font-weight:700; margin:0;">
            Registro anecdótico <span style="font-weight:400; color:var(--texto-3); font-size:.88rem;">— Biblioteca</span>
        </h2>
        <form method="post" action="/registros/biblioteca/sincronizar" style="margin:0; display:flex; gap:.5rem; align-items:center; flex-wrap:nowrap;">
            <?php if (!empty($periodos)): ?>
            <select name="periodo_id" class="bib-sync-periodo">
                <option value="0">Todos los registros</option>
                <?php foreach ($periodos as $p): ?>
                <option value="<?= (int)$p['id'] ?>">Registro <?= (int)$p['numero'] ?><?php
                    if (!empty($p['fecha_inicio']) && !empty($p['fecha_fin'])) {
                        echo ' (' . (new DateTime($p['fecha_inicio']))->format('d/m')
                           . '–'   . (new DateTime($p['fecha_fin']))->format('d/m') . ')';
                    }
                ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <button type="submit" class="sincronizar-btn" style="white-space:nowrap"
                    onclick="return confirm('Importar textos únicos desde las anotaciones del registro elegido (los similares al 85% se omiten automáticamente)?')">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Sincronizar desde anotaciones
            </button>
        </form>
    </div>

    <?php if ($flash): ?>
    <div class="flash-<?= $flash['tipo'] === 'ok' ? 'ok' : 'error' ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <div class="bib-grid">
    <?php foreach ($categorias as $cat): ?>
    <?php $items = $grupos[$cat['key']]; ?>
    <div class="bib-card" data-key="<?= htmlspecialchars($cat['key']) ?>">
        <div class="bib-card-header">
            <div class="bib-card-titulo" onclick="toggleCard(this)" title="Clic para contraer / expandir">
                <svg class="bib-chevron" width="13" height="13" fill="none" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span class="bib-dot <?= $cat['cls'] ?>"></span>
                <?= htmlspecialchars($cat['label']) ?>
                <span class="bib-badge <?= $cat['cls'] ?>"><?= $cat['sub'] ?></span>
                <span style="font-size:.72rem; color:var(--texto-3); font-weight:400;"><?= count($items) ?></span>
            </div>
            <div class="bib-card-acciones">
                <?php if (!empty($items)): ?>
                <a href="/registros/biblioteca/exportar?tipo=<?= urlencode($cat['tipo']) ?>&signo=<?= $cat['signo'] ?>"
                   class="bib-exportar" title="Exportar categoría como archivo de texto">
                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><polyline points="7 10 12 15 17 10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    Exportar
                </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($items)): ?>
        <p class="bib-vacia">Sin anotaciones en esta categoría.</p>
        <?php else: ?>
        <ul class="bib-lista">
            <?php foreach ($items as $it): ?>
            <li class="bib-item">
                <span class="bib-item-texto"><?= htmlspecialchars($it['texto']) ?></span>
                <div class="bib-item-btns">
                    <button type="button" class="btn-icono copiar"
                            data-texto="<?= htmlspecialchars($it['texto'], ENT_QUOTES) ?>"
                            title="Copiar texto">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <button type="button" class="btn-icono"
                            onclick="abrirEditar(<?= (int)$it['id'] ?>, '<?= htmlspecialchars($it['tipo'], ENT_QUOTES) ?>', <?= (int)$it['signo'] ?>, <?= htmlspecialchars(json_encode($it['texto']), ENT_QUOTES) ?>)"
                            title="Editar">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <form method="post" action="/registros/biblioteca/eliminar" style="display:inline"
                          onsubmit="return confirm('¿Eliminar esta anotación de la biblioteca?')">
                        <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
                        <button type="submit" class="btn-icono eliminar" title="Eliminar">
                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M19 6l-1 14H6L5 6M10 11v6M14 11v6M9 6V4h6v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <button type="button" class="bib-agregar"
                onclick="abrirAgregar('<?= $cat['tipo'] ?>', <?= $cat['signo'] ?>)">
            <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            Agregar anotación
        </button>
    </div>
    <?php endforeach; ?>
    </div>

</main>
</div>

<!-- Modal agregar / editar -->
<div id="bib-modal" class="modal-fondo">
    <div class="modal-caja" style="display:flex; flex-direction:column; gap:1rem; min-width:360px; max-width:520px; width:100%">
        <p id="bib-modal-title" style="font-size:.95rem; font-weight:700; margin:0;">Agregar anotación</p>
        <form method="post" action="/registros/biblioteca/guardar" id="bib-form">
            <input type="hidden" name="id"    id="bib-id"    value="0">
            <input type="hidden" name="tipo"  id="bib-tipo"  value="">
            <input type="hidden" name="signo" id="bib-signo" value="">

            <div class="bib-fgroup" style="margin-bottom:.85rem">
                <label>Categoría</label>
                <div id="bib-cat-label" style="font-size:.87rem; font-weight:600; color:var(--texto);
                     padding:.4rem .65rem; border:1px solid var(--borde); border-radius:8px; background:#f8fafc;"></div>
            </div>

            <div class="bib-fgroup" style="margin-bottom:.1rem">
                <label for="bib-texto">Texto de la anotación</label>
                <textarea id="bib-texto" name="texto" required placeholder="Escribí el texto de referencia..."></textarea>
            </div>

            <div class="bib-modal-btns">
                <button type="button" class="gapi-btn-secundario" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="gapi-btn-primario" id="bib-submit-btn">Agregar</button>
            </div>
        </form>
    </div>
</div>

<script>
const LABELS = {
    responsabilidad_1: 'Responsabilidad — Positiva',
    responsabilidad_0: 'Responsabilidad — Negativa',
    integracion_1:     'Integración — Positiva',
    integracion_0:     'Integración — Negativa',
};

// Contraer / expandir cada tarjeta al hacer clic en su título (se recuerda por tarjeta)
function toggleCard(tituloEl) {
    var card = tituloEl.closest('.bib-card');
    if (!card) return;
    card.classList.toggle('colapsada');
    try {
        var k = 'gapi_bib_col_' + card.dataset.key;
        if (card.classList.contains('colapsada')) localStorage.setItem(k, '1');
        else localStorage.removeItem(k);
    } catch (e) {}
}
document.querySelectorAll('.bib-card').forEach(function (card) {
    try {
        if (localStorage.getItem('gapi_bib_col_' + card.dataset.key) === '1') {
            card.classList.add('colapsada');
        }
    } catch (e) {}
});

function abrirAgregar(tipo, signo) {
    document.getElementById('bib-modal-title').textContent = 'Agregar anotación';
    document.getElementById('bib-submit-btn').textContent  = 'Agregar';
    document.getElementById('bib-id').value    = '0';
    document.getElementById('bib-tipo').value  = tipo;
    document.getElementById('bib-signo').value = signo;
    document.getElementById('bib-cat-label').textContent = LABELS[tipo + '_' + signo] ?? '';
    document.getElementById('bib-texto').value = '';
    document.getElementById('bib-modal').classList.add('visible');
    setTimeout(() => document.getElementById('bib-texto').focus(), 60);
}

function abrirEditar(id, tipo, signo, texto) {
    document.getElementById('bib-modal-title').textContent = 'Editar anotación';
    document.getElementById('bib-submit-btn').textContent  = 'Guardar cambios';
    document.getElementById('bib-id').value    = id;
    document.getElementById('bib-tipo').value  = tipo;
    document.getElementById('bib-signo').value = signo;
    document.getElementById('bib-cat-label').textContent = LABELS[tipo + '_' + signo] ?? '';
    document.getElementById('bib-texto').value = texto;
    document.getElementById('bib-modal').classList.add('visible');
    setTimeout(() => document.getElementById('bib-texto').focus(), 60);
}

function cerrarModal() {
    document.getElementById('bib-modal').classList.remove('visible');
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarModal(); });
document.getElementById('bib-modal').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});

// Copiar al portapapeles
document.querySelectorAll('.btn-icono.copiar').forEach(btn => {
    btn.addEventListener('click', async function() {
        const texto = this.dataset.texto;
        try {
            await navigator.clipboard.writeText(texto);
            this.classList.add('copiado');
            const orig = this.innerHTML;
            this.innerHTML = '<svg width="12" height="12" fill="none" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
            setTimeout(() => {
                this.classList.remove('copiado');
                this.innerHTML = orig;
            }, 1500);
        } catch {
            prompt('Copiá este texto:', texto);
        }
    });
});
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
