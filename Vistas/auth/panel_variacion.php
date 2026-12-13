<?php
$tipo       = $esSubio ? 'subio' : 'bajo';
$cantClass  = $esSubio ? 'subio' : 'bajo';
$vmcId      = (int)($_GET['vm_id']       ?? 0);
$vRegDesde  = (int)($_GET['v_reg_desde'] ?? 0);
$backParams = http_build_query(array_filter(['vm_id' => $vmcId ?: null, 'v_reg_desde' => $vRegDesde ?: null]));
$titulo = ($esSubio ? 'Subieron' : 'Bajaron');
$css = <<<'CSS'
.panel-var-header { display:flex; align-items:center; gap:.75rem; margin-bottom:1.5rem; }
    .panel-var-header h2 { margin:0; font-size:1.1rem; }
    .badge-var {
        font-size:.72rem; font-weight:600; padding:.25rem .65rem;
        border-radius:20px; color:#fff;
    }
    .badge-bajo  { background:#dc2626; }
    .badge-subio { background:#16a34a; }
    .volver-link {
        font-size:.83rem; color:var(--texto-3); text-decoration:none;
        display:inline-flex; align-items:center; gap:.3rem; margin-bottom:1.2rem;
    }
    .volver-link:hover { color:var(--primario); }
    .cursos-lista { display:flex; flex-direction:column; gap:.75rem; max-width:660px; }
    .curso-card { background:#fff; border:1px solid var(--borde); border-radius:10px; overflow:hidden; }
    .curso-card-header {
        display:flex; align-items:center; justify-content:space-between;
        padding:.7rem 1rem; gap:.75rem;
        text-decoration:none; color:inherit; transition:background .12s;
    }
    .curso-card-header:hover { background:#f8fafc; }
    .curso-info-materia { font-weight:600; font-size:.9rem; }
    .curso-info-seccion { font-size:.78rem; color:var(--texto-3); margin-top:.1rem; }
    .curso-cant {
        font-size:.78rem; font-weight:700; border-radius:20px; padding:.2rem .6rem;
        white-space:nowrap; flex-shrink:0;
    }
    .curso-cant-bajo  { color:#dc2626; background:#fee2e2; }
    .curso-cant-subio { color:#16a34a; background:#dcfce7; }
    .alumnos-lista { border-top:1px solid var(--borde); padding:.4rem .6rem .5rem; display:flex; flex-direction:column; }
    .alumno-item {
        display:flex; align-items:flex-start; gap:.5rem;
        padding:.32rem .4rem; border-radius:7px; cursor:pointer;
        transition:background .1s;
    }
    .alumno-item:hover { background:#f8fafc; }
    .alumno-notas {
        font-size:.78rem; font-weight:700; padding:.1rem .45rem; border-radius:5px;
        flex-shrink:0; white-space:nowrap; letter-spacing:.03em;
    }
    .alumno-notas-bajo  { color:#dc2626; background:#fee2e2; }
    .alumno-notas-subio { color:#16a34a; background:#dcfce7; }
    .alumno-nombre      { font-size:.83rem; color:var(--texto-2); font-weight:500; }
    .alumno-obs-preview { font-size:.74rem; color:var(--texto-3); font-style:italic; margin-top:.08rem; }

    /* Modal */
    .modal-fondo { display:none; }
    .modal-fondo.visible { display:flex; }
    #obs-popup-label { font-weight:600; font-size:.95rem; margin:0; }
    #obs-popup-ta { width:100%; box-sizing:border-box; border:1px solid var(--borde); border-radius:7px; padding:.55rem .7rem; font-size:.85rem; resize:vertical; font-family:inherit; min-height:90px; }
    #obs-popup-ta:focus { outline:none; border-color:var(--primario); }
    .obs-popup-btns { display:flex; justify-content:flex-end; gap:.5rem; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<a href="/inicio<?= $backParams ? "?$backParams" : '' ?>" class="volver-link">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Volver al Panel
    </a>

    <div class="panel-var-header">
        <h2>Alumnos que <?= $esSubio ? 'subieron' : 'bajaron' ?> su nota</h2>
        <span class="badge-var badge-<?= $cantClass ?>"><?= $esSubio ? '↑ Subieron' : '↓ Bajaron' ?></span>
        <?php if (!empty($periodoLabel)): ?>
        <span style="font-size:.75rem; color:var(--texto-3); margin-left:.25rem;"><?= htmlspecialchars($periodoLabel) ?> → Hoy</span>
        <?php endif; ?>
    </div>

    <?php if (empty($cursos)): ?>
        <p style="color:var(--texto-3);font-size:.9rem;">No hay alumnos que hayan <?= $esSubio ? 'subido' : 'bajado' ?> su nota<?= !empty($periodoLabel) ? " desde {$periodoLabel}" : '' ?>.</p>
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
                <span class="curso-cant curso-cant-<?= $cantClass ?>">
                    <?= count($c['alumnos']) ?> alumno<?= count($c['alumnos']) !== 1 ? 's' : '' ?>
                </span>
            </a>
            <div class="alumnos-lista">
                <?php foreach ($c['alumnos'] as $a): ?>
                <div class="alumno-item"
                     onclick="abrirObs(this, <?= $a['alumno_id'] ?>, <?= $a['etapa_id'] ?>, <?= htmlspecialchars(json_encode($a['nombre']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($a['observacion']), ENT_QUOTES) ?>)">
                    <span class="alumno-notas alumno-notas-<?= $cantClass ?>"><?= $a['nota1'] ?>→<?= $a['nota2'] ?></span>
                    <div>
                        <div class="alumno-nombre"><?= htmlspecialchars($a['nombre']) ?></div>
                        <div class="alumno-obs-preview" id="obs-preview-<?= $a['alumno_id'] ?>-<?= $a['etapa_id'] ?>"><?= htmlspecialchars($a['observacion']) ?></div>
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
    _obsAlumnoId = alumnoId; _obsEtapaId = etapaId;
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
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:`alumno_id=${_obsAlumnoId}&etapa_id=${_obsEtapaId}&observacion=${encodeURIComponent(obs)}&_csrf=${window._csrf}`
    }).then(r=>r.json()).then(d=>{ if(d.ok){ if(_obsPreviewEl) _obsPreviewEl.textContent=obs; document.getElementById('obs-popup').classList.remove('visible'); }});
}
document.addEventListener('keydown', e=>{ if(e.key==='Escape') cerrarObs(false); });
document.getElementById('obs-popup').addEventListener('click', function(e){ if(e.target===this) cerrarObs(false); });
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
