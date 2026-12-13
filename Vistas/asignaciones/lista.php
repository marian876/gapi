<?php
$titulo = 'Asignaciones';
$css = <<<'CSS'
.filtros-bar { display:flex; gap:.6rem; flex-wrap:wrap; align-items:center; margin-bottom:1.25rem; }
.filtros-bar input, .filtros-bar select {
    font-size:.85rem; padding:.4rem .75rem;
    border:1px solid var(--borde); border-radius:var(--radio); background:#fff;
}
.filtros-bar input { min-width:200px; }
.asig-tabla       { width:100%; border-collapse:collapse; font-size:.875rem; }
.asig-tabla th    { text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:var(--texto-3); padding:.5rem .85rem; border-bottom:1px solid var(--borde); font-weight:600; background:#fafafa; }
.asig-tabla td    { padding:.55rem .85rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.asig-tabla tr.inactiva td { opacity:.5; }
.asig-tabla tr.oculta { display:none; }
.badge-ciclo { display:inline-block; border-radius:999px; padding:.1rem .6rem; font-size:.7rem; font-weight:700; }
.badge-eeb1  { background:#dbeafe; color:#1d4ed8; }
.badge-eeb2  { background:#d1fae5; color:#065f46; }
.badge-eeb3  { background:#fef3c7; color:#92400e; }
.badge-em    { background:#ede9fe; color:#6d28d9; }
.acciones-fila { display:flex; gap:.3rem; align-items:center; }
.cont-resultados { font-size:.8rem; color:var(--texto-3); margin-bottom:.5rem; }
.btn-icono {
    display:inline-flex; align-items:center; justify-content:center;
    width:28px; height:28px; border-radius:var(--radio);
    border:1px solid var(--borde); background:#fff; cursor:pointer;
    color:var(--texto-2); text-decoration:none; transition:background .15s, color .15s, border-color .15s;
    flex-shrink:0;
}
.btn-icono:hover                 { background:var(--fondo); }
.btn-icono.icono-peligro         { color:var(--peligro); border-color:#fca5a5; }
.btn-icono.icono-peligro:hover   { background:var(--peligro-bg); }
.btn-icono.icono-advertencia     { color:#d97706; border-color:#fcd34d; }
.btn-icono.icono-advertencia:hover { background:#fef3c7; }
.btn-icono.icono-ok              { color:#16a34a; border-color:#86efac; }
.btn-icono.icono-ok:hover        { background:var(--exito-bg); }
.acciones-fila form              { display:contents; }
.th-sort { cursor:pointer; user-select:none; }
.th-sort:hover { background:#f0f4f8; }
.sort-ind { font-size:.6rem; margin-left:.3rem; color:var(--texto-3); }
.fila-detalle td { padding:.35rem 1rem .55rem 2.5rem; background:#f8fafc; font-size:.78rem; color:var(--texto-2); border-bottom:2px solid var(--borde); }
.fila-detalle td strong { color:var(--texto-1); }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <?php
    $anioId = (int)($anioSeleccionado['id'] ?? 0);
    $urlBase = '/asignaciones' . ($anioId ? "?anio_id=$anioId" : '');
    ?>

    <div class="pagina-header">
        <h2>Asignaciones</h2>
        <div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap">
            <?php if (!empty($anios)): ?>
            <form method="GET" action="/asignaciones" style="display:flex;gap:.4rem;align-items:center">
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
            <button type="button" class="gapi-btn-primario" onclick="document.getElementById('modal-agregar').style.display='flex'">+ Agregar asignación</button>
        </div>
    </div>

    <?php if (empty($secciones)): ?>
    <div style="text-align:center;color:var(--texto-3);padding:3rem">
        No hay secciones para este año académico.<br>
        <a href="/cursos?anio_id=<?= $anioId ?>" class="gapi-btn-secundario" style="margin-top:1rem;display:inline-block">Ir a Cursos y Secciones</a>
    </div>
    <?php else: ?>

    <!-- Filtros -->
    <div class="filtros-bar">
        <input type="text" id="filtro-texto" placeholder="Buscar sección, materia o docente…" oninput="filtrar()">
        <select id="filtro-ciclo" onchange="filtrar()">
            <option value="">Todos los ciclos</option>
            <option value="EEB 1">EEB 1</option>
            <option value="EEB 2">EEB 2</option>
            <option value="EEB 3">EEB 3</option>
            <option value="Educación Media">Educación Media</option>
        </select>
        <select id="filtro-estado" onchange="filtrar()">
            <option value="">Todos los estados</option>
            <option value="1">Activas</option>
            <option value="0">Inactivas</option>
        </select>
        <span class="cont-resultados" id="cont-resultados"></span>
    </div>

    <?php if (empty($asignaciones)): ?>
    <div style="text-align:center;color:var(--texto-3);padding:2rem">No hay asignaciones para este año todavía.</div>
    <?php else: ?>

    <div class="card" style="padding:0;overflow:hidden">
        <table class="asig-tabla" id="tabla-asig">
            <thead>
                <tr>
                    <th class="th-sort" onclick="sortarPor(0,this)">Sección <span class="sort-ind">⇅</span></th>
                    <th class="th-sort" onclick="sortarPor(1,this)">Materia <span class="sort-ind">⇅</span></th>
                    <th class="th-sort" onclick="sortarPor(2,this)">Doc. <span class="sort-ind">⇅</span></th>
                    <th class="th-sort" onclick="sortarPor(3,this)">Estado <span class="sort-ind">⇅</span></th>
                    <th style="width:110px"></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($asignaciones as $a):
                $enUso   = (int)$a['en_uso'] > 0;
                $activo  = (int)$a['activo'];
                $ciclo   = $a['ciclo'];
                $seccion = seccionCorta($a['grado_nombre'], $a['seccion'], $a['especialidad_nombre']);
                $partes    = explode(', ', $a['profesor_nombre'], 2);
                $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1))
                           . '.' . mb_strtoupper(mb_substr($partes[1] ?? '', 0, 1)) . '.';
                $badgeClass = match($ciclo) {
                    'EEB 1'           => 'badge-eeb1',
                    'EEB 2'           => 'badge-eeb2',
                    'EEB 3'           => 'badge-eeb3',
                    'Educación Media' => 'badge-em',
                    default           => '',
                };
            ?>
            <tr class="<?= $activo ? '' : 'inactiva' ?>"
                data-det-id="<?= $a['id'] ?>"
                data-ciclo="<?= htmlspecialchars($ciclo) ?>"
                data-texto="<?= strtolower(htmlspecialchars($seccion . ' ' . $a['materia_nombre'] . ' ' . $a['profesor_nombre'])) ?>"
                data-activo="<?= $activo ?>">
                <td><?= htmlspecialchars($seccion) ?></td>
                <td><?= htmlspecialchars($a['materia_nombre']) ?></td>
                <td><span title="<?= htmlspecialchars($a['profesor_nombre']) ?>" style="cursor:default;font-weight:600"><?= htmlspecialchars($iniciales) ?></span></td>
                <td>
                    <?php if ($activo): ?>
                    <span style="color:#16a34a;font-size:.8rem;font-weight:600">Activa</span>
                    <?php else: ?>
                    <span style="color:#dc2626;font-size:.8rem;font-weight:600">Inactiva</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="acciones-fila">
                        <!-- Detalles -->
                        <button type="button" class="btn-icono" title="Ver detalles"
                                onclick="toggleDet(<?= $a['id'] ?>)">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                        <!-- Calificaciones -->
                        <a href="/asignaciones/ver?id=<?= $a['id'] ?>&amp;anio_id=<?= $anioId ?>"
                           class="btn-icono icono-ok" title="Calificaciones">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                        <!-- Planilla de anotaciones -->
                        <a href="/registros/planilla?mc_id=<?= $a['id'] ?>"
                           class="btn-icono" title="Planilla de anotaciones">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="12" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        </a>
                        <!-- Anotaciones del alumno -->
                        <a href="/registros/anotaciones?mc_id=<?= $a['id'] ?>"
                           class="btn-icono" title="Anotaciones">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                        <!-- Editar -->
                        <a href="/asignaciones/editar?id=<?= $a['id'] ?>&amp;anio_id=<?= $anioId ?>"
                           class="btn-icono" title="Editar">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>
                        </a>
                        <?php if (!$enUso && $activo): ?>
                        <!-- Eliminar -->
                        <form method="POST" action="/asignaciones/eliminar"
                              onsubmit="return confirm('¿Eliminar esta asignación?')">
                            <input type="hidden" name="id"      value="<?= $a['id'] ?>">
                            <input type="hidden" name="anio_id" value="<?= $anioId ?>">
                            <button type="submit" class="btn-icono icono-peligro" title="Eliminar">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                            </button>
                        </form>
                        <?php else: ?>
                        <!-- Desactivar / Activar -->
                        <form method="POST" action="/asignaciones/toggle-activo">
                            <input type="hidden" name="id"      value="<?= $a['id'] ?>">
                            <input type="hidden" name="anio_id" value="<?= $anioId ?>">
                            <?php if ($activo): ?>
                            <button type="submit" class="btn-icono icono-advertencia" title="Desactivar">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                            </button>
                            <?php else: ?>
                            <button type="submit" class="btn-icono icono-ok" title="Activar">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            </button>
                            <?php endif; ?>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <!-- Fila de detalles expandible -->
            <tr class="fila-detalle" id="det-<?= $a['id'] ?>" style="display:none">
                <td colspan="5">
                    <span class="badge-ciclo <?= $badgeClass ?>" style="margin-right:.5rem"><?= htmlspecialchars($ciclo) ?></span>
                    <strong>Docente:</strong> <?= htmlspecialchars($a['profesor_nombre']) ?>
                    <?php if ($a['especialidad_nombre']): ?>
                    &nbsp;·&nbsp; <strong>Especialidad:</strong> <?= htmlspecialchars($a['especialidad_nombre']) ?>
                    <?php endif; ?>
                    &nbsp;·&nbsp; <strong>En uso:</strong> <?= $enUso ? 'Sí (tiene etapas registradas)' : 'No' ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php endif; ?>

</main>
</div>

<!-- ══════════ MODAL: Agregar asignación ══════════ -->
<div id="modal-agregar" class="modal-fondo" style="display:none">
    <div class="modal-caja" style="max-width:500px">
        <h3>Agregar asignación</h3>
        <form method="POST" action="/asignaciones/crear">
            <input type="hidden" name="anio_id" value="<?= $anioId ?>">

            <div class="campo">
                <label>Sección <span style="color:var(--peligro)">*</span></label>
                <select name="curso_id" id="sel-seccion" required onchange="filtrarMaterias()">
                    <option value="" data-ciclo="" data-esp="0">— Seleccioná —</option>
                    <?php foreach ($secciones as $s): ?>
                    <?php $lbl = seccionCorta($s['grado_nombre'], $s['seccion'], $s['especialidad_nombre']); ?>
                    <option value="<?= $s['id'] ?>"
                            data-ciclo="<?= htmlspecialchars($s['ciclo']) ?>"
                            data-esp="<?= (int)($s['especialidad_id'] ?? 0) ?>">
                        <?= htmlspecialchars($lbl) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label>Materia <span style="color:var(--peligro)">*</span></label>
                <select name="materia_id" id="sel-materia" required>
                    <option value="" data-ciclo="" data-esp="0">— Seleccioná sección primero —</option>
                    <?php foreach ($materias as $m): ?>
                    <option value="<?= $m['id'] ?>"
                            data-ciclo="<?= htmlspecialchars($m['ciclo']) ?>"
                            data-esp="<?= (int)($m['especialidad_id'] ?? 0) ?>">
                        <?= htmlspecialchars($m['nombre']) ?>
                        <?= $m['especialidad_nombre'] ? ' (' . htmlspecialchars($m['especialidad_nombre']) . ')' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="campo">
                <label>Docente <span style="color:var(--peligro)">*</span></label>
                <select name="profesor_id" required>
                    <option value="">— Seleccioná —</option>
                    <?php foreach ($profesores as $p): ?>
                    <option value="<?= $p['id'] ?>">
                        <?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:.5rem">
                <button type="button" class="gapi-btn-secundario"
                        onclick="document.getElementById('modal-agregar').style.display='none'">Cancelar</button>
                <button type="submit" class="gapi-btn-primario">Guardar</button>
            </div>
        </form>
    </div>
</div>

<script>
function filtrarMaterias() {
    var sel   = document.getElementById('sel-seccion');
    var opt   = sel.options[sel.selectedIndex];
    var ciclo = opt ? opt.dataset.ciclo : '';
    var espId = opt ? parseInt(opt.dataset.esp || 0) : 0;
    var mat   = document.getElementById('sel-materia');
    mat.value = '';
    Array.from(mat.options).forEach(function(o) {
        if (!o.dataset.ciclo) { o.hidden = false; o.disabled = false; return; }
        var ok = ciclo && o.dataset.ciclo === ciclo &&
                 (ciclo !== 'Educación Media' || parseInt(o.dataset.esp||0) === 0 || parseInt(o.dataset.esp||0) === espId);
        o.hidden = !ok; o.disabled = !ok;
    });
    mat.options[0].text = ciclo ? '— Seleccioná materia —' : '— Seleccioná sección primero —';
}

function filtrar() {
    var texto  = document.getElementById('filtro-texto').value.toLowerCase();
    var ciclo  = document.getElementById('filtro-ciclo').value;
    var estado = document.getElementById('filtro-estado').value;
    var filas  = document.querySelectorAll('#tabla-asig tbody tr:not(.fila-detalle)');
    var vis = 0;
    filas.forEach(function(tr) {
        var ok = true;
        if (texto  && tr.dataset.texto.indexOf(texto)   === -1) ok = false;
        if (ciclo  && tr.dataset.ciclo  !== ciclo)              ok = false;
        if (estado !== '' && tr.dataset.activo !== estado)      ok = false;
        tr.classList.toggle('oculta', !ok);
        var det = document.getElementById('det-' + tr.dataset.detId);
        if (det && !ok) det.style.display = 'none';
        if (ok) vis++;
    });
    document.getElementById('cont-resultados').textContent = vis + ' resultado' + (vis !== 1 ? 's' : '');
}

function toggleDet(id) {
    var det = document.getElementById('det-' + id);
    det.style.display = det.style.display === 'none' ? '' : 'none';
}

var _sortDir = {};
function sortarPor(colIdx, th) {
    _sortDir[colIdx] = _sortDir[colIdx] === 'asc' ? 'desc' : 'asc';
    var asc = _sortDir[colIdx] === 'asc';
    document.querySelectorAll('#tabla-asig thead .sort-ind').forEach(function(s, i) {
        s.textContent = i === colIdx ? (asc ? '▲' : '▼') : '⇅';
    });
    var tbody  = document.querySelector('#tabla-asig tbody');
    var filas  = Array.from(tbody.querySelectorAll('tr:not(.fila-detalle)'));
    filas.sort(function(a, b) {
        var at = a.cells[colIdx].textContent.trim().toLowerCase();
        var bt = b.cells[colIdx].textContent.trim().toLowerCase();
        return asc ? at.localeCompare(bt, 'es') : bt.localeCompare(at, 'es');
    });
    filas.forEach(function(tr) {
        tbody.appendChild(tr);
        var det = document.getElementById('det-' + tr.dataset.detId);
        if (det) tbody.appendChild(det);
    });
}

filtrar();
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
