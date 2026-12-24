<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($registro['nombre_pdf']) ?> — ADiversidad</title>
<link rel="stylesheet" href="/css/gapi.css">
<style>
.adiv-ver-wrap { max-width:720px; }

/* Cabecera del alumno */
.adiv-header {
    display:flex; align-items:center; gap:1rem;
    background:#fff; border:1px solid var(--borde); border-radius:14px;
    padding:1.1rem 1.2rem; margin-bottom:1.4rem;
}
.adiv-avatar-lg {
    width:48px; height:48px; border-radius:50%; flex-shrink:0;
    background:#fef3c7; color:#d97706;
    display:flex; align-items:center; justify-content:center;
    font-size:1.2rem; font-weight:700;
}
.adiv-meta { flex:1; min-width:0; }
.adiv-meta h2 { margin:0 0 .25rem; font-size:1rem; font-weight:700; }
.adiv-meta-sub { font-size:.78rem; color:var(--texto-3); display:flex; gap:.6rem; flex-wrap:wrap; }
.badge-etapa {
    display:inline-block; font-size:.72rem; font-weight:600;
    padding:.18rem .55rem; border-radius:6px;
    background:#eff6ff; color:#1e40af;
}

/* Sección recomendaciones */
.adiv-section { margin-bottom:1.6rem; }
.adiv-section-title {
    font-size:.78rem; font-weight:700; text-transform:uppercase;
    letter-spacing:.04em; color:var(--texto-3); margin-bottom:.7rem;
}
.recom-box {
    background:#fafafa; border:1px solid var(--borde); border-radius:10px;
    padding:1rem 1.1rem;
    font-size:.84rem; line-height:1.65; color:var(--texto);
    white-space:pre-wrap; word-break:break-word;
}

/* Informes */
.informe-card {
    background:#fff; border:1px solid var(--borde); border-radius:10px;
    padding:.85rem 1rem; margin-bottom:.55rem;
}
.informe-header {
    display:flex; align-items:center; gap:.6rem;
    margin-bottom:.55rem; flex-wrap:wrap;
}
.informe-autor { font-size:.78rem; font-weight:600; color:var(--texto-2); }
.informe-fecha { font-size:.74rem; color:var(--texto-3); }
.informe-contenido {
    font-size:.84rem; line-height:1.6; color:var(--texto);
    white-space:pre-wrap; word-break:break-word;
}
.btn-del-informe {
    margin-left:auto; background:none; border:none; cursor:pointer;
    color:var(--texto-3); padding:.2rem; border-radius:5px;
    display:flex; align-items:center;
    transition:color .12s;
}
.btn-del-informe:hover { color:var(--peligro); }

/* Botones header */
.adiv-header-btns { display:flex; align-items:center; gap:.4rem; flex-shrink:0; }
.btn-hdr {
    display:inline-flex; align-items:center; justify-content:center;
    width:30px; height:30px; border-radius:8px; cursor:pointer;
    border:1px solid var(--borde); background:#fff;
    color:var(--texto-3); text-decoration:none;
    transition:background .12s, color .12s, border-color .12s;
}
.btn-hdr:hover         { background:var(--fondo); border-color:#94a3b8; color:var(--texto); }
.btn-hdr.peligro:hover { background:#fee2e2; border-color:#fca5a5; color:var(--peligro); }

/* Botones del formulario de informe */
.btn-inf {
    display:inline-flex; align-items:center; justify-content:center;
    width:30px; height:30px; border-radius:8px; cursor:pointer;
    border:1px solid var(--borde); background:#fff; color:var(--texto-3);
    transition:background .12s, color .12s, border-color .12s;
}
.btn-inf:hover        { background:var(--fondo); border-color:#94a3b8; color:var(--texto); }
.btn-inf.guardar      { background:var(--primario); border-color:var(--primario); color:#fff; }
.btn-inf.guardar:hover { opacity:.88; }

/* Modal edición */
.modal-fondo { display:none; position:fixed; inset:0; background:rgba(0,0,0,.35); z-index:500; align-items:center; justify-content:center; }
.modal-fondo.visible { display:flex; }
.modal-caja-adiv {
    background:#fff; border-radius:14px; padding:1.4rem 1.5rem;
    width:100%; max-width:520px; max-height:90vh; overflow-y:auto;
    display:flex; flex-direction:column; gap:.85rem;
    box-shadow:0 8px 32px rgba(0,0,0,.18);
}
.modal-caja-adiv h3 { margin:0; font-size:.95rem; font-weight:700; }
.adiv-edit-label { font-size:.78rem; font-weight:600; color:var(--texto-2); display:block; margin-bottom:.3rem; }
.adiv-edit-input {
    width:100%; box-sizing:border-box;
    padding:.45rem .7rem; border:1px solid var(--borde); border-radius:8px;
    font-size:.85rem; font-family:inherit; background:#fff;
    transition:border-color .15s;
}
.adiv-edit-input:focus { outline:none; border-color:var(--primario); }
.adiv-edit-row { display:flex; gap:.75rem; }
.adiv-edit-row > div { flex:1; }
.adiv-edit-btns { display:flex; justify-content:flex-end; gap:.5rem; margin-top:.2rem; }

/* Formulario nuevo informe */
.informe-form {
    background:#fff; border:1px solid var(--borde); border-radius:10px;
    padding:1rem 1.1rem; margin-top:.75rem;
}
.informe-form label { font-size:.78rem; font-weight:600; color:var(--texto-2); display:block; margin-bottom:.35rem; }
.informe-form textarea {
    width:100%; box-sizing:border-box; resize:vertical;
    border:1px solid var(--borde); border-radius:8px;
    padding:.55rem .75rem; font-size:.85rem; font-family:inherit;
    line-height:1.55; min-height:100px;
    transition:border-color .15s;
}
.informe-form textarea:focus { outline:none; border-color:var(--primario); }
.informe-form-row { display:flex; align-items:center; gap:.6rem; margin-top:.65rem; flex-wrap:wrap; }
.informe-form-row input[type=date] {
    padding:.38rem .6rem; border:1px solid var(--borde); border-radius:8px;
    font-size:.82rem; font-family:inherit; background:#fff;
}

/* Flash */
.flash { padding:.6rem 1rem; border-radius:8px; margin-bottom:1rem; font-size:.85rem; }
.flash-ok    { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
.flash-error { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
</style>
</head>
<body>
<?php require __DIR__ . '/../layouts/nav.php'; ?>
<div class="layout-right">
<main class="contenedor adiv-ver-wrap">

    <!-- Volver -->
    <a href="/adiversidad" onclick="event.preventDefault(); history.length > 1 ? history.back() : window.location='/adiversidad'"
       style="display:inline-flex; align-items:center; gap:.3rem; font-size:.8rem; color:var(--texto-3); text-decoration:none; margin-bottom:1rem;">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Volver
    </a>

    <?php if ($flash): ?>
    <div class="flash flash-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <?php
    $gradoNombres = [
        1 => 'Primer Curso',  2 => 'Segundo Curso', 3 => 'Tercer Curso',
        7 => 'Séptimo',       8 => 'Octavo',         9 => 'Noveno',
    ];
    $inicial = mb_strtoupper(mb_substr($registro['nombre_pdf'], 0, 1, 'UTF-8'), 'UTF-8');
    $gn = $gradoNombres[(int)$registro['grado']] ?? $registro['grado'];
    ?>

    <!-- Encabezado alumno -->
    <div class="adiv-header">
        <div class="adiv-avatar-lg"><?= htmlspecialchars($inicial) ?></div>
        <div class="adiv-meta">
            <h2><?= htmlspecialchars($registro['nombre_pdf']) ?></h2>
            <div class="adiv-meta-sub">
                <span><?= $gn ?> — <?= htmlspecialchars($registro['seccion']) ?></span>
            </div>
        </div>
        <?php if ($puedeEditar): ?>
        <div class="adiv-header-btns">
            <button class="btn-hdr" title="Editar registro" onclick="abrirEditar()">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24">
                    <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <?php if ($puedeEliminar): ?>
            <form method="post" action="/adiversidad/eliminar" style="margin:0"
                  onsubmit="return confirm('¿Eliminar el registro de <?= htmlspecialchars(addslashes($registro['nombre_pdf'])) ?> y todos sus informes?')">
                <input type="hidden" name="id" value="<?= (int)$registro['id'] ?>">
                <button type="submit" class="btn-hdr peligro" title="Eliminar registro">
                    <svg width="13" height="13" fill="none" viewBox="0 0 24 24">
                        <polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Recomendaciones -->
    <div class="adiv-section">
        <div class="adiv-section-title">Recomendaciones del Dto. de Orientación</div>
        <?php if (trim($registro['recomendaciones']) !== ''): ?>
        <div class="recom-box"><?= htmlspecialchars($registro['recomendaciones']) ?></div>
        <?php else: ?>
        <p style="font-size:.84rem; color:var(--texto-3); font-style:italic;">Sin recomendaciones cargadas.</p>
        <?php endif; ?>
    </div>

    <!-- Informes -->
    <div class="adiv-section">
        <div class="adiv-section-title">Informes de seguimiento (<?= count($informes) ?>)</div>

        <?php if (empty($informes)): ?>
        <p style="font-size:.84rem; color:var(--texto-3); font-style:italic;">Aún no hay informes para este alumno.</p>
        <?php else: ?>
        <?php foreach ($informes as $inf): ?>
        <div class="informe-card">
            <div class="informe-header">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="1.8"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8"/></svg>
                <span class="informe-autor"><?= htmlspecialchars(trim($inf['nombre'] . ' ' . $inf['apellido'])) ?></span>
                <span class="informe-fecha"><?= date('d/m/Y', strtotime($inf['fecha'])) ?></span>
                <?php if ($inf['autor_id'] == $profesorId || $esAdmin): ?>
                <form method="post" action="/adiversidad/informe/eliminar" style="margin:0;"
                      onsubmit="return confirm('¿Eliminar este informe?')">
                    <input type="hidden" name="informe_id"  value="<?= (int)$inf['id'] ?>">
                    <input type="hidden" name="registro_id" value="<?= (int)$registro['id'] ?>">
                    <button type="submit" class="btn-del-informe" title="Eliminar informe">
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </form>
                <?php endif; ?>
            </div>
            <div class="informe-contenido"><?= htmlspecialchars($inf['contenido']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- Nuevo informe -->
        <div class="informe-form">
            <label>Agregar informe</label>
            <form method="post" action="/adiversidad/informe/guardar">
                <input type="hidden" name="registro_id" value="<?= (int)$registro['id'] ?>">
                <textarea name="contenido" placeholder="Escribí las actividades realizadas o el seguimiento del alumno…" required></textarea>
                <div class="informe-form-row">
                    <label style="margin:0; font-size:.78rem; color:var(--texto-3);">Fecha:</label>
                    <input type="date" name="fecha" value="<?= date('Y-m-d') ?>">
                    <div style="display:flex; gap:.4rem; margin-left:auto;">
                        <button type="button" class="btn-inf" title="Copiar texto" onclick="copiarInforme(this)">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24">
                                <rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                        <button type="submit" class="btn-inf guardar" title="Guardar informe">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24">
                                <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <polyline points="17 21 17 13 7 13 7 21" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <polyline points="7 3 7 8 15 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

</main>
</div>

<?php if ($puedeEditar): ?>
<!-- Modal edición -->
<div id="modal-editar" class="modal-fondo">
    <div class="modal-caja-adiv">
        <h3>Editar registro</h3>
        <form method="post" action="/adiversidad/editar">
            <input type="hidden" name="id" value="<?= (int)$registro['id'] ?>">

            <div style="margin-bottom:.75rem">
                <label class="adiv-edit-label">Nombre</label>
                <input class="adiv-edit-input" type="text" name="nombre"
                       value="<?= htmlspecialchars($registro['nombre_pdf']) ?>" required>
            </div>

            <div class="adiv-edit-row" style="margin-bottom:.75rem">
                <div>
                    <label class="adiv-edit-label">Curso</label>
                    <select class="adiv-edit-input" name="grado">
                        <?php foreach ([1=>'Primer Curso',2=>'Segundo Curso',3=>'Tercer Curso',7=>'Séptimo',8=>'Octavo',9=>'Noveno'] as $v => $lbl): ?>
                        <option value="<?= $v ?>" <?= $registro['grado'] == $v ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="adiv-edit-label">Sección</label>
                    <input class="adiv-edit-input" type="text" name="seccion"
                           value="<?= htmlspecialchars($registro['seccion']) ?>" required maxlength="15">
                </div>
            </div>

            <div style="margin-bottom:.75rem">
                <label class="adiv-edit-label">Recomendaciones</label>
                <textarea class="adiv-edit-input" name="recomendaciones"
                          rows="7" style="resize:vertical"><?= htmlspecialchars($registro['recomendaciones'] ?? '') ?></textarea>
            </div>

            <div class="adiv-edit-btns">
                <button type="button" class="gapi-btn-secundario" onclick="cerrarEditar()">Cancelar</button>
                <button type="submit" class="gapi-btn-primario">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirEditar() {
    document.getElementById('modal-editar').classList.add('visible');
}
function cerrarEditar() {
    document.getElementById('modal-editar').classList.remove('visible');
}
document.getElementById('modal-editar').addEventListener('click', function(e) {
    if (e.target === this) cerrarEditar();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') cerrarEditar();
});
</script>
<?php endif; ?>

<script>
function copiarInforme(btn) {
    var ta = btn.closest('form').querySelector('textarea[name=contenido]');
    if (!ta || !ta.value.trim()) return;
    navigator.clipboard.writeText(ta.value.trim()).then(function() {
        var orig = btn.innerHTML;
        btn.innerHTML = '<svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        setTimeout(function() { btn.innerHTML = orig; }, 1500);
    });
}
</script>

</body>
</html>
