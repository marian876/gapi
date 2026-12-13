<?php
$badgeClass = 'curso-badge-' . $nota;
$dotClass   = 'alumno-dot-'  . $nota;
$titulo = 'Nota ' . ($nota) . ' — ' . (htmlspecialchars($etapaLabel));
$css = <<<'CSS'
.panel-nota-header { display:flex; align-items:center; gap:.75rem; margin-bottom:1.5rem; }
    .panel-nota-header h2 { margin:0; font-size:1.1rem; }
    .badge-etapa-small {
        font-size:.72rem; font-weight:600; padding:.25rem .65rem;
        border-radius:20px; background:var(--primario); color:#fff;
    }
    .volver-link {
        font-size:.83rem; color:var(--texto-3); text-decoration:none;
        display:inline-flex; align-items:center; gap:.3rem; margin-bottom:1.2rem;
    }
    .volver-link:hover { color:var(--primario); }
    .cursos-lista { display:flex; flex-direction:column; gap:.75rem; max-width:620px; }
    .curso-card { background:#fff; border:1px solid var(--borde); border-radius:10px; overflow:hidden; }
    .curso-card-header {
        display:flex; align-items:center; justify-content:space-between;
        padding:.7rem 1rem; gap:.75rem;
        text-decoration:none; color:inherit; transition:background .12s;
    }
    .curso-card-header:hover { background:#f8fafc; }
    .curso-info-materia { font-weight:600; font-size:.9rem; }
    .curso-info-seccion { font-size:.78rem; color:var(--texto-3); margin-top:.1rem; }
    .curso-badge {
        font-size:.78rem; font-weight:700;
        border-radius:20px; padding:.2rem .6rem;
        white-space:nowrap; flex-shrink:0;
        display:inline-flex; align-items:center; gap:.3rem;
    }
    .curso-badge-1 { color:#dc2626; background:#fee2e2; }
    .curso-badge-2 { color:#ea580c; background:#ffedd5; }
    .curso-badge-3 { color:#d97706; background:#fef3c7; }
    .curso-badge-4 { color:#65a30d; background:#ecfccb; }
    .curso-badge-5 { color:#16a34a; background:#dcfce7; }
    .alumnos-lista { border-top:1px solid var(--borde); padding:.4rem .6rem .5rem; display:flex; flex-direction:column; }
    .alumno-item {
        display:flex; align-items:flex-start; gap:.5rem;
        padding:.35rem .4rem; border-radius:7px; cursor:pointer;
        transition:background .1s;
    }
    .alumno-item:hover { background:#f8fafc; }
    .alumno-dot {
        width:5px; height:5px; border-radius:50%; flex-shrink:0; margin-top:.52rem;
    }
    .alumno-dot-1 { background:#dc2626; }
    .alumno-dot-2 { background:#ea580c; }
    .alumno-dot-3 { background:#d97706; }
    .alumno-dot-4 { background:#65a30d; }
    .alumno-dot-5 { background:#16a34a; }
    .alumno-nombre     { font-size:.83rem; color:var(--texto-2); font-weight:500; }
    .alumno-obs-preview { font-size:.74rem; color:var(--texto-3); font-style:italic; margin-top:.08rem; }
    .alumno-acciones { margin-left:auto; flex-shrink:0; align-self:center; display:flex; gap:.3rem; }
    .alumno-planilla-btn {
        flex-shrink:0;
        width:24px; height:24px; border-radius:6px; border:1px solid var(--borde);
        background:#fff; display:inline-flex; align-items:center; justify-content:center;
        color:var(--texto-3); text-decoration:none;
        transition:background .12s, color .12s, border-color .12s;
    }
    .alumno-planilla-btn:hover { background:#f0f4ff; color:var(--primario); border-color:var(--primario); }

    /* Modal */
    .modal-fondo { display:none; }
    .modal-fondo.visible { display:flex; }
    #obs-popup-label { font-weight:600; font-size:.95rem; margin:0; }
    #obs-popup-ta {
        width:100%; box-sizing:border-box;
        border:1px solid var(--borde); border-radius:7px;
        padding:.55rem .7rem; font-size:.85rem; resize:vertical;
        font-family:inherit; min-height:90px;
    }
    #obs-popup-ta:focus { outline:none; border-color:var(--primario); }
    .obs-popup-btns { display:flex; justify-content:flex-end; gap:.5rem; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<a href="/inicio" class="volver-link">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Volver al Panel
    </a>

    <div class="panel-nota-header">
        <h2>Alumnos con nota <?= $nota ?></h2>
        <span class="badge-etapa-small"><?= htmlspecialchars($etapaLabel) ?></span>
    </div>

    <?php if (empty($cursos)): ?>
        <p style="color:var(--texto-3);font-size:.9rem;">No hay alumnos con nota <?= $nota ?> en la <?= htmlspecialchars($etapaLabel) ?>.</p>
    <?php else: ?>
    <div class="cursos-lista">
        <?php foreach ($cursos as $c): ?>
        <?php $seccion = seccionCorta($c['grado_nombre'] ?? '', $c['seccion'] ?? '', $c['especialidad_nombre'] ?? null); ?>
        <div class="curso-card">
            <a href="/asignaciones/ver?id=<?= $c['mc_id'] ?>&tab=<?= $etapaTab ?>" class="curso-card-header">
                <div>
                    <div class="curso-info-materia"><?= htmlspecialchars($c['materia']) ?></div>
                    <div class="curso-info-seccion"><?= htmlspecialchars($seccion) ?></div>
                </div>
                <span class="curso-badge <?= $badgeClass ?>">
                    <?= count($c['alumnos']) ?> alumno<?= count($c['alumnos']) !== 1 ? 's' : '' ?>
                </span>
            </a>
            <div class="alumnos-lista">
                <?php foreach ($c['alumnos'] as $a): ?>
                <div class="alumno-item"
                     onclick="window.location='/alumnos/resumen?id=<?= $a['alumno_id'] ?>'">
                    <span class="alumno-dot <?= $dotClass ?>"></span>
                    <div style="flex:1;min-width:0">
                        <div class="alumno-nombre"><?= htmlspecialchars($a['nombre']) ?></div>
                        <div class="alumno-obs-preview" id="obs-preview-<?= $a['alumno_id'] ?>-<?= $a['etapa_id'] ?>"><?= htmlspecialchars($a['observacion']) ?></div>
                    </div>
                    <div class="alumno-acciones">
                        <button class="alumno-planilla-btn" title="Observación"
                                onclick="event.stopPropagation(); abrirObs(null, <?= $a['alumno_id'] ?>, <?= $a['etapa_id'] ?>, <?= htmlspecialchars(json_encode($a['nombre']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($a['observacion']), ENT_QUOTES) ?>)">
                            <svg width="11" height="11" fill="none" viewBox="0 0 24 24">
                                <path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</main>
</div>

<div id="obs-popup" class="modal-fondo">
    <div class="modal-caja" style="display:flex;flex-direction:column;gap:.85rem">
        <p id="obs-popup-label"></p>
        <textarea id="obs-popup-ta" rows="4" placeholder="Sin observaciones…"></textarea>
        <div class="obs-popup-btns">
            <button class="gapi-btn-secundario" onclick="cerrarObs(false)">Cancelar</button>
            <button class="gapi-btn-primario"   onclick="cerrarObs(true)">Guardar</button>
        </div>
    </div>
</div>

<script>
let _obsAlumnoId = 0, _obsEtapaId = 0, _obsPreviewEl = null;

function abrirObs(row, alumnoId, etapaId, nombre, obsActual) {
    _obsAlumnoId  = alumnoId;
    _obsEtapaId   = etapaId;
    _obsPreviewEl = document.getElementById('obs-preview-' + alumnoId + '-' + etapaId);
    document.getElementById('obs-popup-label').textContent = nombre;
    document.getElementById('obs-popup-ta').value = obsActual || '';
    document.getElementById('obs-popup').classList.add('visible');
    document.getElementById('obs-popup-ta').focus();
}

function cerrarObs(guardar) {
    if (!guardar) { document.getElementById('obs-popup').classList.remove('visible'); return; }
    const obs = document.getElementById('obs-popup-ta').value.trim();
    fetch('/asignaciones/guardar-observacion-etapa', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `alumno_id=${_obsAlumnoId}&etapa_id=${_obsEtapaId}&observacion=${encodeURIComponent(obs)}&_csrf=${window._csrf}`
    })
    .then(r => r.json())
    .then(d => {
        if (d.ok) {
            if (_obsPreviewEl) _obsPreviewEl.textContent = obs;
            document.getElementById('obs-popup').classList.remove('visible');
        }
    });
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarObs(false); });
document.getElementById('obs-popup').addEventListener('click', function(e) { if (e.target === this) cerrarObs(false); });
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
