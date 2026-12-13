<?php
$titulo = 'Alumnos';
$css = <<<'CSS'
.th-sort { cursor:pointer; user-select:none; white-space:nowrap; }
.th-sort:hover { color:var(--primario); }
.th-sort::after { content:' ⇅'; opacity:.35; font-size:.7rem; }
.th-sort.asc::after  { content:' ↑'; opacity:.8; }
.th-sort.desc::after { content:' ↓'; opacity:.8; }
.filtros-bar { display:flex; gap:.6rem; flex-wrap:wrap; align-items:center; margin-bottom:1rem; }
.filtros-bar input, .filtros-bar select {
    font-size:.83rem; padding:.35rem .6rem;
    border:1px solid var(--borde); border-radius:var(--radio);
    background:var(--fondo); color:var(--texto-1);
    height:32px;
}
.filtros-bar input { min-width:180px; flex:1; max-width:260px; }
.sin-resultados { text-align:center; padding:2rem; color:var(--texto-3); font-size:.875rem; }
CSS;
$mainAttr = 'style="max-width:900px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Alumnos por curso</h2>
        <form method="GET" action="/alumnos" style="display:flex;align-items:center;gap:.5rem">
            <select name="anio_id" onchange="this.form.submit()" style="font-size:.875rem;padding:.35rem .6rem;border:1px solid var(--borde);border-radius:var(--radio);background:var(--fondo)">
                <?php foreach ($anios as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $a['id'] == $anioId ? 'selected' : '' ?>>
                    <?= $a['anio'] ?><?= $a['activo'] ? ' (activo)' : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (empty($secciones)): ?>
    <p style="color:var(--texto-3)">No hay cursos para este año.</p>
    <?php else:
        // Extraer valores únicos para los filtros
        $niveles      = array_unique(array_column($secciones, 'grado_nombre'));
        $especialidades = array_filter(array_unique(array_column($secciones, 'especialidad_nombre')));
        sort($niveles);
        sort($especialidades);
    ?>

    <!-- Barra de filtros -->
    <div class="filtros-bar">
        <input type="search" id="buscar" placeholder="Buscar curso o alumno…" oninput="filtrar()">
        <select id="filtroNivel" onchange="filtrar()">
            <option value="">Todos los niveles</option>
            <?php foreach ($niveles as $n): ?>
            <option value="<?= htmlspecialchars($n) ?>"><?= htmlspecialchars($n) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($especialidades)): ?>
        <select id="filtroEsp" onchange="filtrar()">
            <option value="">Todas las especialidades</option>
            <?php foreach ($especialidades as $e): ?>
            <option value="<?= htmlspecialchars($e) ?>"><?= htmlspecialchars($e) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <button type="button" onclick="limpiarFiltros()" class="gapi-btn-secundario" style="font-size:.8rem;height:32px;padding:0 .75rem">Limpiar</button>
        <span id="conteo" style="font-size:.8rem;color:var(--texto-3);margin-left:auto"></span>
    </div>

    <!-- Tabla -->
    <div class="card" style="padding:0;overflow:hidden">
        <table id="tablaAlumnos" style="width:100%;border-collapse:collapse;font-size:.875rem">
            <thead>
                <tr style="background:var(--fondo);border-bottom:2px solid var(--borde)">
                    <th class="th-sort" data-col="0" data-tipo="str"
                        style="padding:.55rem .75rem;text-align:left;font-size:.78rem;font-weight:600;color:var(--texto-3)" onclick="ordenar(this)">
                        Nivel
                    </th>
                    <th class="th-sort" data-col="1" data-tipo="str"
                        style="padding:.55rem .75rem;text-align:left;font-size:.78rem;font-weight:600;color:var(--texto-3)" onclick="ordenar(this)">
                        Especialidad
                    </th>
                    <th class="th-sort" data-col="2" data-tipo="str"
                        style="padding:.55rem .75rem;text-align:left;font-size:.78rem;font-weight:600;color:var(--texto-3)" onclick="ordenar(this)">
                        Sección
                    </th>
                    <th class="th-sort" data-col="3" data-tipo="num"
                        style="padding:.55rem .75rem;text-align:center;font-size:.78rem;font-weight:600;color:var(--texto-3)" onclick="ordenar(this)">
                        Alumnos
                    </th>
                    <th style="padding:.55rem .75rem;text-align:right;font-size:.78rem;font-weight:600;color:var(--texto-3)">
                        Acciones
                    </th>
                </tr>
            </thead>
            <tbody id="tbody">
                <?php foreach ($secciones as $s):
                    $esp = $s['especialidad_nombre'] ?? '';
                ?>
                <tr class="fila-curso"
                    data-nivel="<?= htmlspecialchars($s['grado_nombre']) ?>"
                    data-esp="<?= htmlspecialchars($esp) ?>"
                    data-seccion="<?= htmlspecialchars($s['seccion']) ?>"
                    data-alumnos="<?= htmlspecialchars($s['alumnos_nombres'] ?? '') ?>"
                    style="border-top:1px solid var(--borde)">
                    <td style="padding:.45rem .75rem"><?= htmlspecialchars($s['grado_nombre']) ?></td>
                    <td style="padding:.45rem .75rem;color:var(--texto-2)"><?= htmlspecialchars($esp ?: '—') ?></td>
                    <td style="padding:.45rem .75rem;font-weight:600"><?= htmlspecialchars($s['seccion']) ?></td>
                    <td style="padding:.45rem .75rem;text-align:center">
                        <span style="display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:20px;padding:0 6px;border-radius:10px;font-size:.75rem;font-weight:700;background:<?= $s['total_alumnos'] > 0 ? 'var(--primario-bg)' : 'var(--fondo)' ?>;color:<?= $s['total_alumnos'] > 0 ? 'var(--primario)' : 'var(--texto-3)' ?>">
                            <?= $s['total_alumnos'] ?>
                        </span>
                    </td>
                    <td style="padding:.45rem .75rem;text-align:right">
                        <div style="display:inline-flex;gap:.35rem;align-items:center">
                            <!-- Ver -->
                            <a href="/alumnos/ver?curso_id=<?= $s['id'] ?>&anio_id=<?= $anioId ?>"
                               class="btn-icono" title="Ver alumnos"
                               style="width:28px;height:28px">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="1.8"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                            </a>
                            <!-- Importar CSV -->
                            <a href="/alumnos/ver?curso_id=<?= $s['id'] ?>&anio_id=<?= $anioId ?>#importar"
                               class="btn-icono" title="Importar alumnos CSV"
                               style="width:28px;height:28px">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                            <!-- Exportar XLSX -->
                            <a href="/alumnos/exportar?curso_id=<?= $s['id'] ?>"
                               class="btn-icono" title="Exportar lista a Excel"
                               style="width:28px;height:28px">
                                <svg width="14" height="14" fill="none" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    <polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    <line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                    <line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                    <polyline points="10 9 9 9 8 9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div id="sinResultados" class="sin-resultados" style="display:none">Sin cursos que coincidan con el filtro.</div>
    </div>
    <?php endif; ?>
</main>
</div>

<script>
var dirAct = {}, colAct = null;

function ordenar(th) {
    var col  = parseInt(th.dataset.col);
    var tipo = th.dataset.tipo;
    var asc  = dirAct[col] !== true;
    dirAct[col] = asc;

    document.querySelectorAll('.th-sort').forEach(function(t) {
        t.classList.remove('asc','desc');
    });
    th.classList.add(asc ? 'asc' : 'desc');

    var tbody = document.getElementById('tbody');
    var filas = Array.from(tbody.querySelectorAll('tr.fila-curso'));
    filas.sort(function(a, b) {
        var va = a.cells[col].textContent.trim();
        var vb = b.cells[col].textContent.trim();
        if (tipo === 'num') {
            var r = parseFloat(va||0) - parseFloat(vb||0);
        } else {
            var r = va.localeCompare(vb, 'es');
        }
        return asc ? r : -r;
    });
    filas.forEach(function(f) { tbody.appendChild(f); });
}

function norm(s) {
    return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

function filtrar() {
    var buscar = norm(document.getElementById('buscar').value || '');
    var nivel  = (document.getElementById('filtroNivel') ? document.getElementById('filtroNivel').value : '').toLowerCase();
    var esp    = (document.getElementById('filtroEsp')   ? document.getElementById('filtroEsp').value   : '').toLowerCase();

    var filas   = document.querySelectorAll('tr.fila-curso');
    var visibles = 0;
    filas.forEach(function(f) {
        var texto    = norm(f.textContent);
        var fNivel   = f.dataset.nivel.toLowerCase();
        var fEsp     = f.dataset.esp.toLowerCase();
        var fAlumnos = (f.dataset.alumnos || '');
        var palabras = buscar.trim().split(/\s+/).filter(Boolean);
        var matchAlumno = palabras.length === 0 || fAlumnos.split('|').some(function(nombre) {
            var n = norm(nombre);
            return palabras.every(function(p) { return n.includes(p); });
        });
        var ok = (!buscar || texto.includes(buscar) || matchAlumno)
              && (!nivel  || fNivel === nivel)
              && (!esp    || fEsp === esp);
        f.style.display = ok ? '' : 'none';
        if (ok) visibles++;
    });
    document.getElementById('sinResultados').style.display = visibles === 0 ? '' : 'none';
    document.getElementById('tablaAlumnos').style.display  = visibles === 0 ? 'none' : '';
    document.getElementById('conteo').textContent = visibles + ' curso' + (visibles !== 1 ? 's' : '');
}

function limpiarFiltros() {
    document.getElementById('buscar').value = '';
    if (document.getElementById('filtroNivel')) document.getElementById('filtroNivel').value = '';
    if (document.getElementById('filtroEsp'))   document.getElementById('filtroEsp').value   = '';
    filtrar();
}

// Inicializar conteo
window.addEventListener('DOMContentLoaded', function() { filtrar(); });
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
