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
$tiposAbrev = [
    'responsabilidad'        => 'R',
    'integracion'            => 'I',
    'ausencia'               => 'A',
    'ausencia_justificada'   => 'AJ',
    'ausencia_injustificada' => 'AI',
    'ausencia_comunicada'    => 'AC',
    'llegada_tardia'         => 'LT',
    'observacion'            => 'O',
    'entrevista'             => 'E',
];
$tiposConSigno = ['responsabilidad', 'integracion'];
$mcId = (int)($_GET['mc_id'] ?? 0);
$titulo = 'Planilla — Registro anecdótico';
$css = <<<'CSS'
.ra-selector { display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; margin-bottom:.75rem; }
    .ra-selector label { font-size:.8rem; color:var(--texto-3); font-weight:500; }
    .ra-selector select {
        padding:.4rem .65rem; border:1px solid var(--borde); border-radius:8px;
        font-size:.87rem; background:#fff; color:var(--texto); min-width:240px;
    }
    .etapa-filtros { display:flex; gap:.4rem; flex-wrap:wrap; margin-bottom:1.1rem; }
    .btn-etapa {
        font-size:.78rem; font-weight:500; padding:.28rem .75rem; border-radius:20px; cursor:pointer;
        border:1px solid var(--borde); background:#fff; color:var(--texto-2);
        transition:background .12s, color .12s, border-color .12s;
    }
    .btn-etapa:hover   { border-color:var(--primario); color:var(--primario); }
    .btn-etapa.activo  { background:var(--primario); border-color:var(--primario); color:#fff; }

    .alumno-bloque { background:#fff; border:1px solid var(--borde); border-radius:10px; margin-bottom:.75rem; overflow:hidden; max-width:740px; cursor:pointer; transition:box-shadow .12s, border-color .12s; }
    .alumno-bloque:hover { border-color:var(--primario); box-shadow:0 2px 10px rgba(37,99,235,.15); }
    .alumno-bloque:hover .alumno-header { background:#eff4ff; }
    .alumno-header {
        display:flex; align-items:center; justify-content:space-between;
        padding:.65rem 1rem; background:#f8fafc; border-bottom:1px solid var(--borde);
    }
    .alumno-nombre { font-size:.88rem; font-weight:600; }
    .alumno-cant   { font-size:.72rem; color:var(--texto-3); }
    .alumno-integ  { display:flex; gap:.3rem; align-items:center; margin-left:auto; margin-right:.5rem; }
    .integ-badge {
        display:inline-flex; flex-direction:column; align-items:center;
        font-size:.65rem; line-height:1; gap:.18rem;
    }
    .integ-badge span.etiq { color:var(--texto-3); font-size:.6rem; }
    .integ-badge span.val  {
        font-size:.72rem; font-weight:700; padding:.15rem .45rem; border-radius:20px;
        white-space:nowrap;
    }
    .integ-I  { background:#fee2e2; color:#dc2626; }
    .integ-A  { background:#fff7ed; color:#c2410c; }
    .integ-B  { background:#fefce8; color:#a16207; }
    .integ-MB { background:#eff6ff; color:#1d4ed8; }
    .integ-E  { background:#dcfce7; color:#16a34a; }

    .an-lista { padding:.3rem .5rem .4rem; display:flex; flex-direction:column; gap:.2rem; }
    .an-fila {
        display:grid; grid-template-columns:auto 2.4rem 1fr auto;
        align-items:center; gap:.55rem;
        padding:.35rem .5rem; border-radius:7px; font-size:.82rem;
    }
    .an-fila:hover { background:#f8fafc; }

    .an-fecha  { color:var(--texto-3); font-size:.76rem; white-space:nowrap; }
    .an-tipo   {
        font-size:.7rem; font-weight:600; padding:.12rem 0; border-radius:20px;
        white-space:nowrap; text-align:center;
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

    .an-signo  {
        font-size:.72rem; font-weight:800; width:20px; height:20px;
        border-radius:50%; display:inline-flex; align-items:center; justify-content:center;
        flex-shrink:0;
    }
    .signo-pos { background:#dcfce7; color:#16a34a; }
    .signo-neg { background:#fee2e2; color:#dc2626; }

    .an-texto  { color:var(--texto-2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }

    .btn-icono {
        width:26px; height:26px; border-radius:6px; border:1px solid var(--borde);
        background:#fff; cursor:pointer; display:inline-flex; align-items:center;
        justify-content:center; color:var(--texto-3); padding:0; flex-shrink:0;
        transition:background .1s, color .1s, border-color .1s;
    }
    .btn-icono.eliminar            { color:#dc2626; border-color:#fecaca; }
    .btn-icono.eliminar:hover      { background:#fee2e2; border-color:#dc2626; }

    .an-vacia { font-size:.78rem; color:var(--texto-3); padding:.4rem .5rem; font-style:italic; }
    .an-fila.positiva .an-texto { font-weight:700; }
    .sin-curso { font-size:.88rem; color:var(--texto-3); margin-top:1.5rem; }
    .flash-ok, .flash-error { max-width:740px; }

    /* Modal */
    .modal-fondo { display:none; }
    .modal-fondo.visible { display:flex; }
    #an-modal-title { font-size:.95rem; font-weight:700; margin:0; }
    .an-fgroup { display:flex; flex-direction:column; gap:.28rem; }
    .an-fgroup label { font-size:.77rem; color:var(--texto-3); font-weight:500; }
    .an-fgroup select,
    .an-fgroup input[type=date],
    .an-fgroup textarea {
        padding:.42rem .65rem; border:1px solid var(--borde); border-radius:8px;
        font-size:.87rem; font-family:inherit; color:var(--texto); background:#fff;
        transition:border-color .15s; width:100%; box-sizing:border-box;
    }
    .an-fgroup select:focus,
    .an-fgroup input[type=date]:focus,
    .an-fgroup textarea:focus { outline:none; border-color:var(--primario); }
    .an-fgroup textarea { resize:vertical; min-height:72px; }
    .an-form-row { display:grid; grid-template-columns:1fr 1fr; gap:.8rem; }
    .an-signo-row { display:flex; gap:.65rem; }
    .an-signo-opt {
        flex:1; display:flex; align-items:center; justify-content:center; gap:.4rem;
        padding:.42rem; border:2px solid var(--borde); border-radius:9px; cursor:pointer;
        font-size:.84rem; font-weight:600; transition:background .1s, border-color .1s;
    }
    .an-signo-opt input[type=radio] { display:none; }
    .an-signo-opt.pos:has(input:checked) { border-color:#16a34a; background:#dcfce7; color:#16a34a; }
    .an-signo-opt.neg:has(input:checked) { border-color:#dc2626; background:#fee2e2; color:#dc2626; }
    .an-signo-opt.pos { color:#16a34a; }
    .an-signo-opt.neg { color:#dc2626; }
    #an-signo-wrap { display:none; }
    .an-modal-btns { display:flex; justify-content:flex-end; gap:.5rem; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<h2 style="font-size:1.05rem; font-weight:700; margin:0 0 1.1rem;">
        Registro anecdótico <span style="font-weight:400; color:var(--texto-3); font-size:.88rem;">— Planilla</span>
    </h2>

    <?php if ($flash): ?>
    <div class="flash-<?= $flash['tipo'] === 'ok' ? 'ok' : 'error' ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <!-- Selector de curso -->
    <form method="get" action="/registros/planilla" class="ra-selector">
        <label for="ra-mc">Curso:</label>
        <select id="ra-mc" name="mc_id" onchange="this.form.submit()">
            <option value="">— Seleccioná un curso —</option>
            <?php foreach ($cursos as $c): ?>
            <?php $etiq = seccionCorta($c['grado_nombre'] ?? '', $c['seccion'] ?? '', $c['especialidad_nombre'] ?? null) . ' — ' . $c['materia']; ?>
            <option value="<?= $c['id'] ?>" <?= $mcId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($etiq) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if (!empty($etapas)): ?>
    <div class="etapa-filtros">
        <button class="btn-etapa activo" onclick="filtrarEtapa(null)" data-etapa="">Todas</button>
        <?php foreach ($etapas as $et): ?>
        <button class="btn-etapa" onclick="filtrarEtapa('<?= $et['fecha_inicio'] ?>', '<?= $et['fecha_fin'] ?>')"
                data-etapa="<?= $et['fecha_inicio'] ?>">
            <?= htmlspecialchars($et['nombre']) ?>
        </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($mcId === 0): ?>
        <p class="sin-curso">Seleccioná un curso para ver la planilla de anotaciones.</p>
    <?php elseif (empty($alumnos)): ?>
        <p class="sin-curso">No hay alumnos registrados en este curso todavía.</p>
    <?php else: ?>

    <?php foreach ($alumnos as $al): ?>
    <?php
    $aid  = (int)$al['id'];
    $anns = $anotacionesMap[$aid] ?? [];
    ?>
    <div class="alumno-bloque" id="alumno-<?= $aid ?>"
         onclick="window.location.href='/alumnos/resumen?id=<?= $aid ?>'"
         title="Ver resumen del alumno">
        <div class="alumno-header">
            <div>
                <span class="alumno-nombre"><?= htmlspecialchars($al['nombre_completo']) ?></span>
                <?php if (!empty($anns)): ?>
                <span class="alumno-cant"> · <?= count($anns) ?> anotación<?= count($anns) !== 1 ? 'es' : '' ?></span>
                <?php endif; ?>
            </div>
            <?php
            $intAl = $integracionMap[$aid] ?? [];
            if (!empty($intAl)):
            ?>
            <div class="alumno-integ">
                <?php foreach ([1 => '1ra', 2 => '2da'] as $n => $lbl): ?>
                <?php if (isset($intAl[$n])): ?>
                <div class="integ-badge">
                    <span class="etiq"><?= $lbl ?></span>
                    <span class="val integ-<?= htmlspecialchars($intAl[$n]) ?>"><?= htmlspecialchars($intAl[$n]) ?></span>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <button type="button" class="btn-icono" title="Agregar anotación"
                    onclick="event.stopPropagation(); abrirModal(<?= $aid ?>, <?= htmlspecialchars(json_encode($al['nombre_completo']), ENT_QUOTES) ?>)"
                    style="width:28px;height:28px;border-radius:7px;">
                <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/><line x1="5" y1="12" x2="19" y2="12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            </button>
        </div>

        <?php if (empty($anns)): ?>
        <p class="an-vacia">Sin anotaciones.</p>
        <?php else: ?>
        <div class="an-lista">
            <?php foreach ($anns as $an): ?>
            <?php
            $tipoKey  = $an['tipo'];
            $tipoNom  = $tiposLabel[$tipoKey] ?? $tipoKey;
            $tipoAbrev= $tiposAbrev[$tipoKey] ?? strtoupper(substr($tipoKey, 0, 2));
            $tipoClass= 'tipo-' . $tipoKey;
            ?>
            <div class="an-fila<?= ($an['signo'] ?? null) == 1 ? ' positiva' : '' ?>" data-fecha="<?= htmlspecialchars($an['fecha']) ?>">
                <span class="an-fecha"><?= (new DateTime($an['fecha']))->format('d/m') ?></span>
                <span class="an-tipo <?= htmlspecialchars($tipoClass) ?>" title="<?= htmlspecialchars($tipoNom) ?>"><?= htmlspecialchars($tipoAbrev) ?></span>
                <span class="an-texto" title="<?= htmlspecialchars($an['texto']) ?>"><?= htmlspecialchars($an['texto']) ?></span>
                <form method="post" action="/registros/anotacion/eliminar" style="display:inline"
                      onclick="event.stopPropagation()"
                      onsubmit="return confirm('¿Eliminar esta anotación?')">
                    <input type="hidden" name="id"    value="<?= (int)$an['id'] ?>">
                    <input type="hidden" name="mc_id" value="<?= $mcId ?>">
                    <button type="submit" class="btn-icono eliminar" title="Eliminar">
                        <svg width="12" height="12" fill="none" viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M19 6l-1 14H6L5 6M10 11v6M14 11v6M9 6V4h6v2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>

</main>
</div>

<!-- Modal anotación -->
<div id="an-modal" class="modal-fondo">
    <div class="modal-caja" style="display:flex;flex-direction:column;gap:.95rem">
        <p id="an-modal-title">Nueva anotación</p>
        <form method="post" action="/registros/anotacion/guardar">
            <input type="hidden" name="alumno_id"        id="an-alumno-id"  value="">
            <input type="hidden" name="materia_curso_id" value="<?= $mcId ?>">

            <div class="an-fgroup" style="margin-bottom:.85rem">
                <label for="an-tipo">Tipo</label>
                <select id="an-tipo" name="tipo" onchange="toggleSigno(this.value)" required>
                    <?php foreach ($tiposLabel as $k => $v): ?>
                    <option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div id="an-signo-wrap" style="margin-bottom:.85rem">
                <label style="font-size:.77rem; color:var(--texto-3); font-weight:500; display:block; margin-bottom:.28rem">Signo</label>
                <div class="an-signo-row">
                    <label class="an-signo-opt pos">
                        <input type="radio" name="signo" value="1"> + Positivo
                    </label>
                    <label class="an-signo-opt neg">
                        <input type="radio" name="signo" value="0"> − Negativo
                    </label>
                </div>
            </div>

            <div class="an-form-row" style="margin-bottom:.85rem">
                <div class="an-fgroup">
                    <label for="an-fecha">Fecha</label>
                    <input type="date" id="an-fecha" name="fecha" required>
                </div>
            </div>

            <div class="an-fgroup" style="margin-bottom:.85rem">
                <label for="an-texto">Descripción</label>
                <textarea id="an-texto" name="texto" placeholder="Escribí la anotación…"></textarea>
            </div>

            <div class="an-modal-btns">
                <button type="button" class="gapi-btn-secundario" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="gapi-btn-primario">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
var tiposConSigno = <?= json_encode($tiposConSigno) ?>;

function toggleSigno(tipo) {
    var wrap = document.getElementById('an-signo-wrap');
    wrap.style.display = tiposConSigno.indexOf(tipo) >= 0 ? 'block' : 'none';
}
function abrirModal(alumnoId, nombre) {
    document.getElementById('an-alumno-id').value     = alumnoId;
    document.getElementById('an-modal-title').textContent = 'Anotación — ' + nombre;
    document.getElementById('an-tipo').value          = 'responsabilidad';
    document.getElementById('an-fecha').value         = '';
    document.getElementById('an-texto').value         = '';
    document.querySelectorAll('#an-signo-wrap input[type=radio]').forEach(function(r){ r.checked = false; });
    toggleSigno('responsabilidad');
    document.getElementById('an-modal').classList.add('visible');
}
function cerrarModal() {
    document.getElementById('an-modal').classList.remove('visible');
}
document.addEventListener('keydown', function(e) { if (e.key === 'Escape') cerrarModal(); });
document.getElementById('an-modal').addEventListener('click', function(e) { if (e.target === this) cerrarModal(); });

function filtrarEtapa(inicio, fin) {
    document.querySelectorAll('.btn-etapa').forEach(function(b) {
        b.classList.toggle('activo', inicio == null ? b.dataset.etapa === '' : b.dataset.etapa === inicio);
    });
    document.querySelectorAll('.an-fila').forEach(function(f) {
        if (inicio == null) { f.style.display = ''; return; }
        var d = f.dataset.fecha;
        f.style.display = (d >= inicio && d <= fin) ? '' : 'none';
    });
}
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
