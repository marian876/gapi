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
$mcId   = (int)($_GET['mc_id'] ?? 0);
$anioId = (int)($anioSeleccionado['id'] ?? 0);
$titulo = 'Anotaciones — Registro anecdótico';
$css = <<<'CSS'
/* ── Modo lista (mismo diseño que Planilla) ── */
    .filtros-bar { display:flex; gap:.6rem; flex-wrap:wrap; align-items:center; margin-bottom:1.25rem; }
    .filtros-bar input, .filtros-bar select {
        font-size:.85rem; padding:.4rem .75rem;
        border:1px solid var(--borde); border-radius:var(--radio); background:#fff;
    }
    .filtros-bar input { min-width:200px; }
    .asig-tabla       { width:100%; border-collapse:collapse; font-size:.875rem; }
    .asig-tabla th    { text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:var(--texto-3); padding:.5rem .85rem; border-bottom:1px solid var(--borde); font-weight:600; background:#fafafa; }
    .asig-tabla td    { padding:.55rem .85rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .asig-tabla tr.oculta { display:none; }
    .asig-tabla tbody tr { cursor:pointer; transition:background .12s; }
    .asig-tabla tbody tr:hover { background:#eff4ff; }
    .asig-tabla tbody tr:hover td { color:var(--texto); }
    .cont-resultados { font-size:.8rem; color:var(--texto-3); margin-bottom:.5rem; }
    .link-curso { color:inherit; text-decoration:none; font-weight:500; }
    .link-curso:hover { color:var(--primario); text-decoration:underline; }
    .fecha-act { font-size:.75rem; color:var(--texto-3); white-space:nowrap; }
    .th-sort { cursor:pointer; user-select:none; }
    .th-sort:hover { background:#f0f4f8; }
    .sort-ind { font-size:.6rem; margin-left:.3rem; color:var(--texto-3); }

    /* ── Modo detalle ── */
    .ra-volver { display:inline-flex; align-items:center; gap:.35rem; font-size:.82rem; color:var(--texto-3); text-decoration:none; margin-bottom:.9rem; }
    .ra-volver:hover { color:var(--primario); }
    .ra-detalle-head { display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; margin-bottom:1rem; }
    .ra-detalle-titulo { font-size:1.05rem; font-weight:700; margin:0; }
    .ra-detalle-materia { font-weight:400; color:var(--texto-3); font-size:.88rem; }
    .ra-selector { display:flex; align-items:center; gap:.65rem; flex-wrap:wrap; margin-bottom:.75rem; }
    .ra-selector label { font-size:.8rem; color:var(--texto-3); font-weight:500; }
    .ra-selector select {
        padding:.4rem .65rem; border:1px solid var(--borde); border-radius:8px;
        font-size:.87rem; background:#fff; color:var(--texto); min-width:180px;
    }
    .etapa-filtros { display:flex; gap:.4rem; flex-wrap:wrap; margin-bottom:1.1rem; }
    .btn-etapa {
        font-size:.78rem; font-weight:500; padding:.28rem .75rem; border-radius:20px; cursor:pointer;
        border:1px solid var(--borde); background:#fff; color:var(--texto-2);
        transition:background .12s, color .12s, border-color .12s;
    }
    .btn-etapa:hover  { border-color:var(--primario); color:var(--primario); }
    .btn-etapa.activo { background:var(--primario); border-color:var(--primario); color:#fff; }

    .alumno-bloque { background:#fff; border:1px solid var(--borde); border-radius:10px; margin-bottom:.75rem; overflow:hidden; max-width:740px; cursor:pointer; transition:box-shadow .12s, border-color .12s; }
    .alumno-bloque:hover { border-color:var(--primario); box-shadow:0 2px 10px rgba(37,99,235,.15); }
    .alumno-bloque:hover .alumno-header { background:#eff4ff; }
    .alumno-header {
        display:flex; align-items:center; justify-content:space-between;
        padding:.65rem 1rem; background:#f8fafc; border-bottom:1px solid var(--borde);
    }
    .alumno-nombre { font-size:.88rem; font-weight:600; }
    .alumno-cant   { font-size:.72rem; color:var(--texto-3); }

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
<?php if ($flash): ?>
    <div class="flash-<?= $flash['tipo'] === 'ok' ? 'ok' : 'error' ?>" style="max-width:740px"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <?php if ($mcId === 0): ?>
    <!-- ═══════════════ MODO LISTA (diseño Planilla) ═══════════════ -->
    <div class="pagina-header">
        <h2>Anotaciones</h2>
        <?php if (!empty($anios)): ?>
        <form method="GET" action="/registros/anotaciones" style="display:flex;gap:.4rem;align-items:center">
            <?php if ($esAdmin && !empty($filtroProfesorId)): ?>
            <input type="hidden" name="profesor_id" value="<?= (int)$filtroProfesorId ?>">
            <?php endif; ?>
            <select name="anio_id" onchange="this.form.submit()"
                    style="font-size:.85rem;padding:.4rem .75rem;border:1px solid var(--borde);border-radius:var(--radio);background:#fff">
                <?php foreach ($anios as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $anioId == $a['id'] ? 'selected' : '' ?>>
                    <?= $a['anio'] ?><?= $a['activo'] ? ' (activo)' : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php endif; ?>
    </div>

    <?php if (empty($cursos)): ?>
    <div style="text-align:center;color:var(--texto-3);padding:2rem">No hay cursos asignados para este año todavía.</div>
    <?php else: ?>

    <?php
    $ordenCiclos = ['EEB 1','EEB 2','EEB 3','Educación Media'];
    $ciclosEnUso = array_values(array_intersect(
        $ordenCiclos,
        array_unique(array_column($cursos, 'ciclo'))
    ));
    ?>
    <!-- Filtros -->
    <div class="filtros-bar">
        <input type="text" id="filtro-texto" placeholder="Buscar sección o materia…" oninput="filtrar()">
        <?php if (count($ciclosEnUso) > 1): ?>
        <select id="filtro-ciclo" onchange="filtrar()">
            <option value="">Todos los ciclos</option>
            <?php foreach ($ciclosEnUso as $c): ?>
            <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <?php if ($esAdmin && !empty($profesores)): ?>
        <select id="filtro-profesor" onchange="filtrarProfesor(this.value)">
            <option value="">Todos los docentes</option>
            <?php foreach ($profesores as $p): ?>
            <option value="<?= $p['id'] ?>" <?= $filtroProfesorId == $p['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <span class="cont-resultados" id="cont-resultados"></span>
    </div>

    <div class="card" style="padding:0;overflow:hidden">
        <table class="asig-tabla" id="tabla-asig">
            <thead>
                <tr>
                    <th class="th-sort" onclick="sortarPor(0,this)">Curso <span class="sort-ind">⇅</span></th>
                    <th class="th-sort" onclick="sortarPor(1,this)">Materia <span class="sort-ind">⇅</span></th>
                    <?php if ($esAdmin): ?>
                    <th class="th-sort" onclick="sortarPor(2,this)">Doc. <span class="sort-ind">⇅</span></th>
                    <?php endif; ?>
                    <th style="text-align:right;padding-right:1rem">Última act.</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cursos as $c):
                $seccion = seccionCorta($c['grado_nombre'] ?? '', $c['seccion'] ?? '', $c['especialidad_nombre'] ?? null);
                $partes    = explode(', ', $c['profesor_nombre'] ?? '', 2);
                $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1))
                           . '.' . mb_strtoupper(mb_substr($partes[1] ?? '', 0, 1)) . '.';
                $urlVer  = '/registros/anotaciones?mc_id=' . (int)$c['id'] . '&anio_id=' . $anioId;
                $ultAct  = !empty($c['ultima_actualizacion'])
                    ? date('d/m/Y', strtotime($c['ultima_actualizacion']))
                    : null;
            ?>
            <tr data-ciclo="<?= htmlspecialchars($c['ciclo'] ?? '') ?>"
                data-texto="<?= strtolower(htmlspecialchars($seccion . ' ' . ($c['materia_nombre'] ?? $c['materia']))) ?>"
                data-url="<?= htmlspecialchars($urlVer) ?>"
                onclick="window.location.href=this.dataset.url">
                <td style="font-weight:500"><?= htmlspecialchars($seccion) ?></td>
                <td><?= htmlspecialchars($c['materia_nombre'] ?? $c['materia']) ?></td>
                <?php if ($esAdmin): ?>
                <td><span title="<?= htmlspecialchars($c['profesor_nombre'] ?? '') ?>" style="font-weight:600"><?= htmlspecialchars($iniciales) ?></span></td>
                <?php endif; ?>
                <td style="text-align:right;padding-right:1rem">
                    <?php if ($ultAct): ?><span class="fecha-act"><?= $ultAct ?></span><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <!-- ═══════════════ MODO DETALLE (curso seleccionado) ═══════════════ -->
    <?php $seccionAct = $cursoActual ? seccionCorta($cursoActual['grado_nombre'] ?? '', $cursoActual['seccion'] ?? '', $cursoActual['especialidad_nombre'] ?? null) : ''; ?>
    <a href="/registros/anotaciones?anio_id=<?= $anioId ?>" class="ra-volver">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M19 12H5M12 5l-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Volver a la lista
    </a>

    <div class="ra-detalle-head">
        <h2 class="ra-detalle-titulo">
            <?= htmlspecialchars($seccionAct) ?>
            <span class="ra-detalle-materia">— <?= htmlspecialchars($cursoActual['materia'] ?? '') ?></span>
        </h2>
    </div>

    <!-- Selector de registro + importar -->
    <form method="get" action="/registros/anotaciones" class="ra-selector">
        <input type="hidden" name="mc_id" value="<?= $mcId ?>">
        <input type="hidden" name="anio_id" value="<?= $anioId ?>">
        <?php if (!empty($periodos)): ?>
        <label for="ra-periodo">Registro:</label>
        <select id="ra-periodo" name="periodo_id" onchange="this.form.submit()">
            <option value="">Todos</option>
            <?php foreach ($periodos as $p): ?>
            <?php
            $fi = $p['fecha_inicio'] ? (new DateTime($p['fecha_inicio']))->format('d/m') : '';
            $ff = $p['fecha_fin']    ? (new DateTime($p['fecha_fin']))->format('d/m')    : '';
            $label = 'Registro ' . $p['numero'] . ($fi ? " ($fi – $ff)" : '');
            ?>
            <option value="<?= $p['id'] ?>" data-etapa="<?= (int)($p['etapa'] ?? 0) ?>" <?= $periodoId === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <a href="/registros/importar?mc_id=<?= $mcId ?>" class="btn-icono"
           title="Importar anotaciones desde PDF"
           style="width:32px;height:32px;border-radius:8px;text-decoration:none;flex-shrink:0;">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </a>
    </form>

    <?php if (!empty($etapas)): ?>
    <div class="etapa-filtros">
        <button class="btn-etapa activo" onclick="filtrarEtapa(null, null, null)" data-etapa="">Todas</button>
        <?php foreach ($etapas as $et): ?>
        <button class="btn-etapa" onclick="filtrarEtapa('<?= $et['fecha_inicio'] ?>', '<?= $et['fecha_fin'] ?>', <?= (int)$et['etapa'] ?>)"
                data-etapa="<?= $et['fecha_inicio'] ?>">
            <?= htmlspecialchars($et['nombre']) ?>
        </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (empty($alumnos)): ?>
        <p class="sin-curso">No hay alumnos registrados en este curso todavía.</p>
    <?php else: ?>

    <?php foreach ($alumnos as $al): ?>
    <?php
    $aid          = (int)$al['id'];
    $anns         = $anotacionesMap[$aid] ?? [];
    $nombreMostrar = $al['nombre_registro'] ?: $al['nombre_completo'];
    ?>
    <div class="alumno-bloque"
         onclick="window.location.href='/alumnos/resumen?id=<?= $aid ?>'"
         title="Ver resumen del alumno">
        <div class="alumno-header">
            <div>
                <span class="alumno-nombre"><?= htmlspecialchars($nombreMostrar) ?></span>
                <?php if (!empty($anns)): ?>
                <span class="alumno-cant"> · <?= count($anns) ?> anotación<?= count($anns) !== 1 ? 'es' : '' ?></span>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-icono" title="Agregar anotación"
                    onclick="event.stopPropagation(); abrirModal(<?= $aid ?>, <?= htmlspecialchars(json_encode($nombreMostrar), ENT_QUOTES) ?>)"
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
                    <input type="hidden" name="id"         value="<?= (int)$an['id'] ?>">
                    <input type="hidden" name="mc_id"      value="<?= $mcId ?>">
                    <input type="hidden" name="periodo_id" value="<?= $periodoId ?>">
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
    <?php endif; ?>

</main>
</div>

<?php if ($mcId > 0): ?>
<!-- Modal anotación -->
<div id="an-modal" class="modal-fondo">
    <div class="modal-caja" style="display:flex;flex-direction:column;gap:.95rem">
        <p id="an-modal-title">Nueva anotación</p>
        <form method="post" action="/registros/anotacion/guardar">
            <input type="hidden" name="alumno_id"        id="an-alumno-id"  value="">
            <input type="hidden" name="materia_curso_id" value="<?= $mcId ?>">
            <input type="hidden" name="periodo_id"       value="<?= $periodoId ?>">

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
<?php endif; ?>

<script>
<?php if ($mcId === 0): ?>
/* ── Modo lista ── */
function filtrar() {
    var texto    = document.getElementById('filtro-texto').value.toLowerCase();
    var selCiclo = document.getElementById('filtro-ciclo');
    var ciclo    = selCiclo ? selCiclo.value : '';
    var filas    = document.querySelectorAll('#tabla-asig tbody tr');
    var vis = 0;
    filas.forEach(function(tr) {
        var ok = true;
        if (texto && tr.dataset.texto.indexOf(texto) === -1) ok = false;
        if (ciclo && tr.dataset.ciclo !== ciclo)             ok = false;
        tr.classList.toggle('oculta', !ok);
        if (ok) vis++;
    });
    var cont = document.getElementById('cont-resultados');
    if (cont) cont.textContent = vis + ' resultado' + (vis !== 1 ? 's' : '');
}

function filtrarProfesor(profesorId) {
    var url = new URL(window.location.href);
    if (profesorId) { url.searchParams.set('profesor_id', profesorId); }
    else            { url.searchParams.delete('profesor_id'); }
    window.location.href = url.toString();
}

var _sortDir = {};
function sortarPor(colIdx, th) {
    _sortDir[colIdx] = _sortDir[colIdx] === 'asc' ? 'desc' : 'asc';
    var asc = _sortDir[colIdx] === 'asc';
    document.querySelectorAll('#tabla-asig thead .sort-ind').forEach(function(s, i) {
        s.textContent = i === colIdx ? (asc ? '▲' : '▼') : '⇅';
    });
    var tbody = document.querySelector('#tabla-asig tbody');
    var filas = Array.from(tbody.querySelectorAll('tr'));
    filas.sort(function(a, b) {
        var at = a.cells[colIdx] ? a.cells[colIdx].textContent.trim().toLowerCase() : '';
        var bt = b.cells[colIdx] ? b.cells[colIdx].textContent.trim().toLowerCase() : '';
        return asc ? at.localeCompare(bt, 'es') : bt.localeCompare(at, 'es');
    });
    filas.forEach(function(tr) { tbody.appendChild(tr); });
}

filtrar();
<?php else: ?>
/* ── Modo detalle ── */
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

function filtrarEtapa(inicio, fin, etapaNum) {
    document.querySelectorAll('.btn-etapa').forEach(function(b) {
        b.classList.toggle('activo', inicio == null ? b.dataset.etapa === '' : b.dataset.etapa === inicio);
    });
    document.querySelectorAll('.an-fila').forEach(function(f) {
        if (inicio == null) { f.style.display = ''; return; }
        var d = f.dataset.fecha;
        f.style.display = (d >= inicio && d <= fin) ? '' : 'none';
    });

    // Filtrar las opciones del selector "Registro" según la etapa marcada
    var sel = document.getElementById('ra-periodo');
    if (sel) {
        Array.from(sel.options).forEach(function(op) {
            if (op.value === '') return;  // "Todos" siempre visible
            op.hidden = (etapaNum != null && op.dataset.etapa !== String(etapaNum));
        });
        // Si el registro elegido no pertenece a la etapa, volver a "Todos"
        var cur = sel.selectedOptions[0];
        if (etapaNum != null && cur && cur.value !== '' && cur.dataset.etapa !== String(etapaNum)) {
            sel.value = '';
        }
    }
}
<?php endif; ?>
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
