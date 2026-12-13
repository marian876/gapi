<?php
$titulo = 'Planilla';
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
.asig-tabla tr.oculta { display:none; }
.asig-tabla tbody tr { cursor:pointer; transition:background .12s; }
.asig-tabla tbody tr:hover { background:#eff4ff; }
.cont-resultados { font-size:.8rem; color:var(--texto-3); margin-bottom:.5rem; }
.link-curso { color:inherit; text-decoration:none; font-weight:500; }
.link-curso:hover { color:var(--primario); text-decoration:underline; }
.fecha-act { font-size:.75rem; color:var(--texto-3); white-space:nowrap; }
.th-sort { cursor:pointer; user-select:none; }
.th-sort:hover { background:#f0f4f8; }
.sort-ind { font-size:.6rem; margin-left:.3rem; color:var(--texto-3); }
.btn-registro-multiple {
    display:inline-flex; align-items:center; gap:.3rem;
    padding:.4rem .75rem; border:1px solid var(--borde); border-radius:var(--radio);
    background:#fff; font-size:.8rem; font-weight:600; cursor:pointer;
    color:var(--texto-2); transition:background .12s, color .12s;
}
.btn-registro-multiple:hover { background:var(--fondo); color:var(--texto); }
.btn-registro-multiple:disabled { opacity:.5; cursor:default; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <?php
    $anioId           = (int)($anioSeleccionado['id'] ?? 0);
    $esAdmin          = isset($esAdmin) ? $esAdmin : in_array('gestionar_cursos', $_SESSION['permisos'] ?? [], true);
    $filtroProfesorId = isset($filtroProfesorId) ? $filtroProfesorId : 0;
    ?>

    <div class="pagina-header">
        <h2>Planilla</h2>
        <?php if (!empty($anios)): ?>
        <form method="GET" action="/planilla" style="display:flex;gap:.4rem;align-items:center">
            <?php if ($esAdmin && $filtroProfesorId): ?>
            <input type="hidden" name="profesor_id" value="<?= $filtroProfesorId ?>">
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

    <?php if (empty($secciones)): ?>
    <div style="text-align:center;color:var(--texto-3);padding:3rem">
        No hay secciones para este año académico.
    </div>
    <?php elseif (empty($asignaciones)): ?>
    <div style="text-align:center;color:var(--texto-3);padding:2rem">No hay asignaciones para este año todavía.</div>
    <?php else: ?>

    <?php
    $ordenCiclos  = ['EEB 1','EEB 2','EEB 3','Educación Media'];
    $ciclosEnUso  = array_values(array_intersect(
        $ordenCiclos,
        array_unique(array_column($asignaciones, 'ciclo'))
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
        <span style="flex:1"></span>
        <button type="button" class="btn-registro-multiple" id="btn-r1" onclick="copiarRegistroEtapa(1)" title="Copiar Nombre y TP de la 1ra Etapa de todos los cursos listados">
            <span id="btn-r1-label">R1</span>
        </button>
        <button type="button" class="btn-registro-multiple" id="btn-r2" onclick="copiarRegistroEtapa(2)" title="Copiar Nombre y TP de la 2da Etapa de todos los cursos listados">
            <span id="btn-r2-label">R2</span>
        </button>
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
            <?php foreach ($asignaciones as $a):
                $ciclo   = $a['ciclo'];
                $seccion = seccionCorta($a['grado_nombre'], $a['seccion'], $a['especialidad_nombre']);
                $partes    = explode(', ', $a['profesor_nombre'], 2);
                $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1))
                           . '.' . mb_strtoupper(mb_substr($partes[1] ?? '', 0, 1)) . '.';
                $urlVer  = '/asignaciones/ver?id=' . $a['id'] . '&anio_id=' . $anioId . '&from=planilla';
                $ultAct  = $a['ultima_actualizacion']
                    ? date('d/m/Y', strtotime($a['ultima_actualizacion']))
                    : null;
            ?>
            <tr data-ciclo="<?= htmlspecialchars($ciclo) ?>" data-mc-id="<?= (int) $a['id'] ?>"
                data-texto="<?= strtolower(htmlspecialchars($seccion . ' ' . $a['materia_nombre'])) ?>"
                data-url="<?= htmlspecialchars($urlVer) ?>"
                onclick="window.location.href=this.dataset.url">
                <td style="font-weight:500"><?= htmlspecialchars($seccion) ?></td>
                <td><?= htmlspecialchars($a['materia_nombre']) ?></td>
                <?php if ($esAdmin): ?>
                <td><span title="<?= htmlspecialchars($a['profesor_nombre']) ?>" style="font-weight:600"><?= htmlspecialchars($iniciales) ?></span></td>
                <?php endif; ?>
                <td style="text-align:right;padding-right:1rem">
                    <?php if ($ultAct): ?>
                    <span class="fecha-act"><?= $ultAct ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

</main>
</div>

<script>
function filtrar() {
    var texto  = document.getElementById('filtro-texto').value.toLowerCase();
    var selCiclo = document.getElementById('filtro-ciclo');
    var ciclo  = selCiclo ? selCiclo.value : '';
    var filas  = document.querySelectorAll('#tabla-asig tbody tr');
    var vis = 0;
    filas.forEach(function(tr) {
        var ok = true;
        if (texto && tr.dataset.texto.indexOf(texto) === -1) ok = false;
        if (ciclo && tr.dataset.ciclo !== ciclo)             ok = false;
        tr.classList.toggle('oculta', !ok);
        if (ok) vis++;
    });
    document.getElementById('cont-resultados').textContent = vis + ' resultado' + (vis !== 1 ? 's' : '');
}

function filtrarProfesor(profesorId) {
    var url = new URL(window.location.href);
    if (profesorId) {
        url.searchParams.set('profesor_id', profesorId);
    } else {
        url.searchParams.delete('profesor_id');
    }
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

// ── R1 / R2: copiar Nombre + TP de todos los cursos listados, uno bajo otro ──
function registroEscapeHtml(s) {
    var d = document.createElement('div');
    d.textContent = s;
    return d.innerHTML;
}

function construirBloqueRegistro(titulo, filas, maxTxt) {
    var borde  = '1px solid #cbd5e1';
    var fF     = 'font-family:Arial,Helvetica,sans-serif;';
    var nowrap = 'white-space:nowrap;';
    var blanco = 'color:#ffffff !important;';

    var html = '<div style="' + fF + 'display:inline-block">';

    html += '<table style="width:100%;border-collapse:collapse;margin-bottom:8px"><tr>';
    html += '<td style="' + fF + nowrap + 'font-size:15px;font-weight:bold;color:#1e293b;padding:0 12px 0 0">' + registroEscapeHtml(titulo) + '</td>';
    html += '<td style="' + fF + nowrap + 'font-size:13px;font-weight:bold;color:#1e293b;text-align:right;padding:0">Total: ' + registroEscapeHtml(maxTxt) + '</td>';
    html += '</tr></table>';

    html += '<table style="width:100%;border-collapse:collapse;' + fF + 'font-size:13px">';
    html += '<tbody><tr>';
    html += '<td style="text-align:left;padding:6px 14px;background:#2563eb;font-weight:bold;border:' + borde + ';' + nowrap + '"><span style="' + blanco + '">Nombre</span></td>';
    html += '<td style="text-align:center;padding:6px 14px;background:#2563eb;font-weight:bold;border:' + borde + ';' + nowrap + '"><span style="' + blanco + '">TP</span></td>';
    html += '</tr>';

    filas.forEach(function (fila, i) {
        var fondo = (i % 2 === 0) ? '#ffffff' : '#f8fafc';
        html += '<tr>';
        html += '<td style="padding:5px 14px;border:' + borde + ';background:' + fondo + ';' + nowrap + '">' + registroEscapeHtml(fila[0]) + '</td>';
        html += '<td style="padding:5px 14px;border:' + borde + ';background:' + fondo + ';text-align:center;font-weight:600;' + nowrap + '">' + registroEscapeHtml(fila[1]) + '</td>';
        html += '</tr>';
    });

    html += '<tr>';
    html += '<td style="padding:6px 14px;border:' + borde + ';background:#eff6ff;font-weight:bold;' + nowrap + '">Total</td>';
    html += '<td style="padding:6px 14px;border:' + borde + ';background:#eff6ff;font-weight:bold;text-align:center;' + nowrap + '">' + registroEscapeHtml(maxTxt) + '</td>';
    html += '</tr>';

    html += '</tbody></table></div>';
    return html;
}

function registroCopiarHtml(html, idLabel, textoLabel) {
    var contenedor = document.createElement('div');
    contenedor.innerHTML = html;
    contenedor.style.position = 'fixed';
    contenedor.style.left = '-9999px';
    contenedor.style.top  = '0';
    document.body.appendChild(contenedor);

    var seleccion   = document.getSelection();
    var rangoPrevio = seleccion.rangeCount > 0 ? seleccion.getRangeAt(0) : null;

    var rango = document.createRange();
    rango.selectNodeContents(contenedor);
    seleccion.removeAllRanges();
    seleccion.addRange(rango);

    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }

    seleccion.removeAllRanges();
    if (rangoPrevio) seleccion.addRange(rangoPrevio);
    document.body.removeChild(contenedor);

    var lbl = document.getElementById(idLabel);
    if (ok) {
        if (lbl) {
            lbl.textContent = '¡Copiado!';
            setTimeout(function () { lbl.textContent = textoLabel; }, 1500);
        }
    } else {
        alert('No se pudo copiar automáticamente. Probá de nuevo o copiá manualmente.');
    }
}

function copiarRegistroEtapa(etapaNum) {
    var ids = [];
    document.querySelectorAll('#tabla-asig tbody tr').forEach(function (tr) {
        if (tr.classList.contains('oculta')) return;
        if (tr.dataset.mcId) ids.push(tr.dataset.mcId);
    });
    if (!ids.length) {
        alert('No hay cursos para copiar.');
        return;
    }

    var idBtnLabel    = 'btn-r' + etapaNum + '-label';
    var lbl           = document.getElementById(idBtnLabel);
    var textoOriginal = lbl ? lbl.textContent : ('R' + etapaNum);
    if (lbl) lbl.textContent = '…';

    fetch('/asignaciones/registro-multiple?etapa=' + etapaNum + '&ids=' + ids.join(','))
        .then(function (r) { return r.json(); })
        .then(function (cursos) {
            if (lbl) lbl.textContent = textoOriginal;
            if (!cursos.length) {
                alert('No se encontraron datos para copiar.');
                return;
            }
            var html = '<div style="font-family:Arial,Helvetica,sans-serif">';
            cursos.forEach(function (c, i) {
                html += construirBloqueRegistro(c.titulo, c.filas, c.max);
                if (i < cursos.length - 1) html += '<div style="height:18px;line-height:18px">&nbsp;</div>';
            });
            html += '</div>';
            registroCopiarHtml(html, idBtnLabel, textoOriginal);
        })
        .catch(function () {
            if (lbl) lbl.textContent = textoOriginal;
            alert('No se pudo obtener el registro. Reintentá.');
        });
}

filtrar();
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
