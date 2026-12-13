<?php
$titulo = 'Aplazados';
$css = <<<'CSS'
/* Botones de etapa, tarjetas de curso, leyenda y estado vacío: clases compartidas en gapi.css */
.apl-tabla { width:100%; border-collapse:collapse; font-size:.83rem; }
.apl-tabla th {
    font-size:.68rem; text-transform:uppercase; letter-spacing:.03em; color:var(--texto-3);
    font-weight:600; padding:.4rem .3rem; border-bottom:1px solid var(--borde); text-align:center;
    background:#fafafa;
}
.apl-tabla th.col-alumno { text-align:left; padding-left:.9rem; min-width:150px; }
.apl-tabla th.col-med    { width:42px; cursor:help; }
.apl-tabla td { padding:.4rem .3rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; text-align:center; }
.apl-tabla td.col-alumno { text-align:left; padding-left:.9rem; font-weight:500; color:var(--texto); }
.apl-tabla tr:last-child td { border-bottom:none; }
.apl-tabla input[type=checkbox] { width:16px; height:16px; cursor:pointer; accent-color:var(--primario); }

/* Control de Notificación: número + estado (enviado/firmado), varias notificaciones */
.apl-tabla th.col-notif { width:92px; }
.apl-tabla td.col-notif { padding:.3rem .15rem; }
.notif-ctl { display:inline-flex; align-items:center; gap:.1rem; }
.notif-nav {
    border:none; background:transparent; cursor:pointer; color:var(--texto-3);
    font-size:1.05rem; line-height:1; padding:0 .12rem; border-radius:4px;
}
.notif-nav:hover { color:var(--primario); background:var(--fondo); }
.notif-num { font-size:.72rem; font-weight:700; color:var(--texto-2); min-width:11px; text-align:center; }
.notif-badge {
    border:1.5px solid var(--borde); background:#fff; cursor:pointer;
    width:21px; height:21px; border-radius:50%; font-size:.82rem; line-height:1;
    display:inline-flex; align-items:center; justify-content:center; padding:0;
    font-weight:800; transition:color .12s, border-color .12s, box-shadow .12s, background .12s;
}
.notif-badge.vacio   { color:#cbd5e1; border-style:dashed; }
.notif-badge.enviado { color:#dc2626; border-color:#dc2626; }
.notif-badge.firmado { color:#16a34a; border-color:#16a34a; background:#f0fdf4; }
.notif-badge:hover   { box-shadow:0 0 0 2px rgba(37,99,235,.18); }
.apl-coment {
    width:100%; box-sizing:border-box; font-size:.82rem; font-family:inherit;
    padding:.35rem .5rem; border:1px solid var(--borde); border-radius:7px; background:#fff; color:var(--texto);
}
.apl-coment:focus { outline:none; border-color:var(--primario); }
.apl-coment-td { min-width:220px; }
.apl-estado { font-size:.75rem; color:#16a34a; min-width:14px; display:inline-block; }

/* Nombre clicable en toda la celda + resaltado de toda la fila (como en calificaciones) */
.apl-tabla td.col-alumno { cursor:pointer; }
.apl-tabla tbody tr:hover td { background:#f0f6ff; }
.apl-tabla tr.seleccionado td { background:#dbeafe !important; }

/* Panel flotante (no modal, arrastrable) */
.apl-panel {
    position:fixed; top:90px; right:24px; width:340px; max-height:76vh;
    background:#fff; border:1px solid var(--borde); border-radius:12px;
    box-shadow:0 10px 40px rgba(0,0,0,.18); z-index:1000; display:flex; flex-direction:column;
}
.apl-panel-head {
    display:flex; align-items:center; gap:.5rem; cursor:move; user-select:none;
    padding:.6rem .85rem; background:var(--fondo); border-bottom:1px solid var(--borde);
    border-radius:12px 12px 0 0;
}
.apl-panel-nombre { font-size:.86rem; font-weight:700; flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.apl-panel-cerrar { border:none; background:transparent; cursor:pointer; color:var(--texto-3); font-size:1.05rem; line-height:1; padding:.1rem .35rem; }
.apl-panel-cerrar:hover { color:var(--peligro); }
.apl-panel-body { padding:.6rem .85rem .85rem; overflow-y:auto; font-size:.8rem; }
.apl-sec { font-size:.68rem; text-transform:uppercase; letter-spacing:.04em; color:var(--texto-3); font-weight:700; margin:.75rem 0 .3rem; }
.apl-sec:first-child { margin-top:0; }
.apl-nota-linea { padding:.15rem 0; }
.apl-nota-linea b { font-size:.95rem; }
.apl-etapa-lbl { font-size:.7rem; color:var(--texto-3); font-weight:600; margin:.35rem 0 .1rem; }
.apl-tarea { display:flex; justify-content:space-between; gap:.5rem; padding:.14rem 0; border-bottom:1px solid #f5f5f5; }
.apl-tarea span:first-child { color:var(--texto-2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.apl-pts { font-weight:700; white-space:nowrap; }
.apl-pts.ok { color:#16a34a; } .apl-pts.low { color:#dc2626; } .apl-pts.nd { color:var(--texto-3); font-weight:400; }
.apl-an { padding:.22rem 0; border-bottom:1px solid #f5f5f5; color:var(--texto-2); }
.apl-an.pos { font-weight:600; }
.apl-an-f { color:var(--texto-3); font-size:.72rem; margin-right:.35rem; }
.apl-empty { color:var(--texto-3); font-style:italic; padding:.4rem 0; }
.nota-1{color:#dc2626}.nota-2{color:#ea580c}.nota-3{color:#d97706}.nota-4{color:#65a30d}.nota-5{color:#16a34a}
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<h2 style="font-size:1.05rem; font-weight:700; margin:0 0 1rem;">
        Aplazados <span style="font-weight:400; color:var(--texto-3); font-size:.88rem;">— seguimiento de medidas</span>
    </h2>

    <div class="controles-fila">
        <div class="etapa-btns">
            <a href="/aplazados?etapa=1" class="etapa-btn <?= $etapa === 1 ? 'activo' : '' ?>">1ra Etapa</a>
            <a href="/aplazados?etapa=2" class="etapa-btn <?= $etapa === 2 ? 'activo' : '' ?>">2da Etapa</a>
        </div>
    </div>

    <?php if (empty($cursos)): ?>
    <div class="lista-vacia">No hay alumnos aplazados en esta etapa. 🎉</div>
    <?php else: ?>

    <?php foreach ($cursos as $curso): ?>
    <div class="curso-card">
        <div class="curso-card-header">
            <span class="curso-card-seccion"><?= htmlspecialchars($curso['seccion_label']) ?></span>
            <span class="curso-card-materia"><?= htmlspecialchars($curso['materia']) ?></span>
            <span class="curso-card-cant"><?= count($curso['alumnos']) ?> aplazado<?= count($curso['alumnos']) !== 1 ? 's' : '' ?></span>
        </div>
        <table class="apl-tabla">
            <thead>
                <tr>
                    <th class="col-alumno">Alumno</th>
                    <?php foreach ($medidas as $claveM => $m): ?>
                    <th class="<?= $claveM === 'notificacion' ? 'col-notif' : 'col-med' ?>" title="<?= htmlspecialchars($m['label']) ?>"><?= htmlspecialchars($m['ini']) ?></th>
                    <?php endforeach; ?>
                    <th class="col-alumno" style="min-width:220px">Comentario</th>
                    <th style="width:20px"></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($curso['alumnos'] as $al): ?>
            <?php
                $seg = $seguimiento[$curso['mc_id'] . '_' . $al['id']] ?? null;
                // Notificaciones guardadas (JSON): {actual, estados:{n:'enviado'|'firmado'}}
                $notif       = ($seg && !empty($seg['notificaciones'])) ? json_decode($seg['notificaciones'], true) : null;
                $notifEst    = (is_array($notif) && !empty($notif['estados']) && is_array($notif['estados'])) ? $notif['estados'] : [];
                $notifActual = (is_array($notif) && !empty($notif['actual'])) ? (int)$notif['actual'] : 1;
            ?>
            <tr data-alumno="<?= $al['id'] ?>" data-mc="<?= $curso['mc_id'] ?>">
                <td class="col-alumno" onclick="abrirPanel(this.closest('tr'), '<?= htmlspecialchars(addslashes($al['nombre']), ENT_QUOTES) ?>')" title="Ver trabajos, notas y anotaciones"><?= htmlspecialchars($al['nombre']) ?></td>
                <?php foreach ($medidas as $clave => $m): ?>
                    <?php if ($clave === 'notificacion'): ?>
                <td class="col-notif">
                    <div class="notif-ctl" data-actual="<?= $notifActual ?>"
                         data-estados='<?= htmlspecialchars(json_encode($notifEst ?: new stdClass), ENT_QUOTES) ?>'>
                        <button type="button" class="notif-nav" data-dir="-1" tabindex="-1" title="Notificación anterior">‹</button>
                        <span class="notif-num">1</span>
                        <button type="button" class="notif-badge" title="Estado de la notificación"></button>
                        <button type="button" class="notif-nav" data-dir="1" tabindex="-1" title="Siguiente notificación">›</button>
                    </div>
                </td>
                    <?php else: ?>
                <td>
                    <input type="checkbox" class="med" data-clave="<?= $clave ?>"
                           title="<?= htmlspecialchars($m['label']) ?>"
                           <?= ($seg && (int)$seg[$clave] === 1) ? 'checked' : '' ?>>
                </td>
                    <?php endif; ?>
                <?php endforeach; ?>
                <td class="apl-coment-td">
                    <input type="text" class="apl-coment" placeholder="Observaciones…"
                           value="<?= htmlspecialchars($seg['comentario'] ?? '') ?>">
                </td>
                <td><span class="apl-estado"></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>

    <?php endif; ?>

    <p class="lista-leyenda" style="margin-top:1.75rem; padding-top:.85rem; border-top:1px dashed var(--borde); font-size:.72rem;">
        Marcá las medidas tomadas con cada alumno aplazado (nota 1) y agregá un comentario. Se guarda solo.
        <br>Referencias:
        <?php $refs = [];
        foreach ($medidas as $m) { $refs[] = '<strong>' . htmlspecialchars($m['ini']) . '</strong> ' . htmlspecialchars($m['label']); }
        echo implode(' · ', $refs); ?>
        <br>En <strong>N</strong> (Notificación): con ‹ › elegís el número de notificación; un clic en el círculo marca
        <span style="color:#dc2626;font-weight:700">●</span> enviada, otro clic <span style="color:#16a34a;font-weight:700">✓</span> devuelta firmada, y un tercero la deja sin marcar.
    </p>

</main>
</div>

<!-- Panel flotante (no modal, arrastrable) -->
<div id="apl-panel" class="apl-panel" style="display:none">
    <div class="apl-panel-head" id="apl-panel-head">
        <span class="apl-panel-nombre" id="apl-panel-nombre">Alumno</span>
        <button type="button" class="apl-panel-cerrar" onclick="cerrarPanel()" title="Cerrar">✕</button>
    </div>
    <div class="apl-panel-body" id="apl-panel-body"></div>
</div>

<script>
var ETAPA = <?= (int)$etapa ?>;

var APL_TIPOS = {
    responsabilidad:'Responsabilidad', integracion:'Integración', ausencia:'Ausencia',
    ausencia_justificada:'Ausencia justificada', ausencia_injustificada:'Ausencia injustificada',
    ausencia_comunicada:'Ausencia comunicada', llegada_tardia:'Llegada tardía',
    observacion:'Observación', entrevista:'Entrevista'
};

function abrirPanel(tr, nombre) {
    document.querySelectorAll('.apl-tabla tr.seleccionado').forEach(function(r){ r.classList.remove('seleccionado'); });
    tr.classList.add('seleccionado');

    document.getElementById('apl-panel-nombre').textContent = nombre;
    var body = document.getElementById('apl-panel-body');
    body.innerHTML = '<div class="apl-empty">Cargando…</div>';
    document.getElementById('apl-panel').style.display = 'flex';

    gapiGet('/aplazados/detalle?alumno_id=' + tr.dataset.alumno + '&mc_id=' + tr.dataset.mc + '&etapa=' + ETAPA)
    .then(function(d){
        if (!d.ok) { body.innerHTML = '<div class="apl-empty">No se pudo cargar.</div>'; return; }
        body.innerHTML = aplRender(d);
    })
    .catch(function(){ body.innerHTML = '<div class="apl-empty">Error al cargar.</div>'; });
}

function aplRender(d) {
    var h = '';
    // Notas
    h += '<div class="apl-sec">Notas por etapa</div>';
    if (d.notas.length) {
        d.notas.forEach(function(n){
            h += '<div class="apl-nota-linea">' + n.etapa + 'ª etapa: '
               + '<b class="nota-' + (n.nota!=null?n.nota:'') + '">' + (n.nota!=null?n.nota:'–') + '</b>'
               + ' · Puntaje de proceso: <b>' + (n.puntaje_total!=null?n.puntaje_total:'–') + '/' + n.max_total + '</b>'
               + (n.r ? ' · R: ' + gapiEsc(n.r) : '') + (n.i ? ' · I: ' + gapiEsc(n.i) : '') + '</div>';
        });
    } else { h += '<div class="apl-empty">Sin notas.</div>'; }

    // Trabajos por etapa
    h += '<div class="apl-sec">Trabajos</div>';
    if (d.tareas.length) {
        var porEtapa = {};
        d.tareas.forEach(function(t){ (porEtapa[t.etapa] = porEtapa[t.etapa] || []).push(t); });
        Object.keys(porEtapa).forEach(function(e){
            h += '<div class="apl-etapa-lbl">' + e + 'ª etapa</div>';
            porEtapa[e].forEach(function(t){
                var cls = (t.pts==null) ? 'nd' : (t.max>0 && (t.pts/t.max)>=0.5 ? 'ok' : 'low');
                h += '<div class="apl-tarea"><span>' + gapiEsc(t.nombre) + '</span>'
                   + '<span class="apl-pts ' + cls + '">' + (t.pts!=null?t.pts:'–') + '/' + t.max + '</span></div>';
            });
        });
    } else { h += '<div class="apl-empty">Sin trabajos.</div>'; }

    // Anotaciones
    h += '<div class="apl-sec">Anotaciones</div>';
    if (d.anotaciones.length) {
        d.anotaciones.forEach(function(a){
            var txt = a.texto && a.texto.trim() !== '' ? a.texto : (APL_TIPOS[a.tipo] || a.tipo);
            h += '<div class="apl-an' + (a.signo===1?' pos':'') + '">'
               + '<span class="apl-an-f">' + gapiFechaCorta(a.fecha) + '</span>' + gapiEsc(txt) + '</div>';
        });
    } else { h += '<div class="apl-empty">Sin anotaciones.</div>'; }

    return h;
}

function cerrarPanel() {
    document.getElementById('apl-panel').style.display = 'none';
    document.querySelectorAll('.apl-tabla tr.seleccionado').forEach(function(r){ r.classList.remove('seleccionado'); });
}

// ── Arrastrar el panel por su encabezado ──
(function(){
    var panel = document.getElementById('apl-panel');
    var head  = document.getElementById('apl-panel-head');
    var dragging = false, offX = 0, offY = 0;
    head.addEventListener('mousedown', function(e){
        if (e.target.classList.contains('apl-panel-cerrar')) return;
        dragging = true;
        var rect = panel.getBoundingClientRect();
        offX = e.clientX - rect.left;
        offY = e.clientY - rect.top;
        // Fijar por left/top y anular el right para poder moverlo libremente
        panel.style.left = rect.left + 'px';
        panel.style.top  = rect.top + 'px';
        panel.style.right = 'auto';
        document.body.style.userSelect = 'none';
        e.preventDefault();
    });
    document.addEventListener('mousemove', function(e){
        if (!dragging) return;
        var x = Math.max(0, Math.min(window.innerWidth  - 60, e.clientX - offX));
        var y = Math.max(0, Math.min(window.innerHeight - 40, e.clientY - offY));
        panel.style.left = x + 'px';
        panel.style.top  = y + 'px';
    });
    document.addEventListener('mouseup', function(){
        dragging = false;
        document.body.style.userSelect = '';
    });
})();

function guardarSeguimiento(tr) {
    var fd = new FormData();
    fd.append('alumno_id', tr.dataset.alumno);
    fd.append('materia_curso_id', tr.dataset.mc);
    fd.append('etapa', ETAPA);
    tr.querySelectorAll('.med').forEach(function (chk) {
        if (chk.checked) fd.append(chk.dataset.clave, '1');
    });
    var notif = tr.querySelector('.notif-ctl');
    if (notif) {
        fd.append('notificaciones', JSON.stringify({
            actual:  parseInt(notif.dataset.actual || '1', 10),
            estados: notifGetEstados(notif)
        }));
    }
    fd.append('comentario', tr.querySelector('.apl-coment').value);
    var est = tr.querySelector('.apl-estado');
    gapiEstado(est, 'guardando');
    gapiPost('/aplazados/guardar', fd)
        .then(function (j) { gapiEstado(est, !!j.ok); })
        .catch(function () { gapiEstado(est, false); });
}

// ── Control de Notificación (número + estado enviado/firmado + fechas) ──
function notifGetEstados(ctl) {
    var e = {};
    try { e = JSON.parse(ctl.dataset.estados || '{}') || {}; } catch (x) {}
    if (Array.isArray(e)) { var o = {}; e.forEach(function (v, i) { if (v) o[i] = v; }); e = o; }
    // Compatibilidad: convertir strings antiguos a objeto {e, fe, fd}
    Object.keys(e).forEach(function (k) {
        if (typeof e[k] === 'string') e[k] = { e: e[k], fe: null, fd: null };
    });
    return e;
}
function notifSetEstados(ctl, estados) { ctl.dataset.estados = JSON.stringify(estados); }

function notifRender(ctl) {
    var actual  = parseInt(ctl.dataset.actual || '1', 10);
    if (actual < 1) actual = 1;
    ctl.dataset.actual = actual;
    var estados = notifGetEstados(ctl);
    ctl.querySelector('.notif-num').textContent = actual;

    var badge = ctl.querySelector('.notif-badge');
    var cell = estados[actual];
    var st = cell ? cell.e : null;
    badge.classList.remove('vacio', 'enviado', 'firmado');
    if (st === 'firmado') {
        badge.textContent = '✓'; badge.classList.add('firmado');
        badge.title = 'N°' + actual + ': devuelta firmada — clic para dejar sin marcar';
    } else if (st === 'enviado') {
        badge.textContent = '●'; badge.classList.add('enviado');
        badge.title = 'N°' + actual + ': enviada — clic para marcar devuelta firmada';
    } else {
        badge.textContent = '○'; badge.classList.add('vacio');
        badge.title = 'N°' + actual + ': sin marcar — clic para marcar enviada';
    }
}

function notifBadgeClick() {
    var ctl = this.closest('.notif-ctl');
    var actual = parseInt(ctl.dataset.actual || '1', 10);
    var estados = notifGetEstados(ctl);
    var cell = estados[actual];
    var e = cell ? cell.e : null;
    if (!e) {                                   // sin marcar → enviada (fecha de hoy)
        estados[actual] = { e: 'enviado', fe: gapiHoy(), fd: null };
    } else if (e === 'enviado') {               // enviada → firmada (fecha de devolución hoy)
        cell.e = 'firmado'; cell.fd = gapiHoy();
    } else {                                    // firmada → sin marcar
        delete estados[actual];
    }
    notifSetEstados(ctl, estados);
    notifRender(ctl);
    guardarSeguimiento(ctl.closest('tr'));
}

function notifNavClick() {
    var ctl = this.closest('.notif-ctl');
    var dir = parseInt(this.dataset.dir, 10);
    var actual = parseInt(ctl.dataset.actual || '1', 10);
    var estados = notifGetEstados(ctl);
    var maxUsed = 0;
    Object.keys(estados).forEach(function (k) { maxUsed = Math.max(maxUsed, parseInt(k, 10)); });
    if (dir > 0) actual = Math.min(actual + 1, maxUsed + 1);  // permite crear una nueva
    else         actual = Math.max(1, actual - 1);
    ctl.dataset.actual = actual;
    notifRender(ctl);
    guardarSeguimiento(ctl.closest('tr'));  // recordar en qué número quedó
}

document.querySelectorAll('.notif-ctl').forEach(function (ctl) {
    notifRender(ctl);
    ctl.querySelector('.notif-badge').addEventListener('click', notifBadgeClick);
    ctl.querySelectorAll('.notif-nav').forEach(function (n) { n.addEventListener('click', notifNavClick); });
});

// Guardar al marcar/desmarcar una casilla
document.querySelectorAll('.apl-tabla .med').forEach(function (chk) {
    chk.addEventListener('change', function () { guardarSeguimiento(chk.closest('tr')); });
});

// Guardar el comentario (con pequeño retraso al escribir)
document.querySelectorAll('.apl-tabla .apl-coment').forEach(function (inp) {
    var t = null;
    inp.addEventListener('input', function () {
        clearTimeout(t);
        t = setTimeout(function () { guardarSeguimiento(inp.closest('tr')); }, 900);
    });
});
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
