<?php
$titulo = 'Alumnos';
$css = <<<'CSS'
.buscar-wrap { max-width:680px; }

/* Buscador */
.buscar-box {
    position:relative; margin-bottom:1.25rem;
}
.buscar-input {
    width:100%; box-sizing:border-box;
    padding:.6rem .9rem .6rem 2.4rem;
    border:1px solid var(--borde); border-radius:10px;
    font-size:.9rem; background:#fff; color:var(--texto);
    transition:border-color .15s;
    font-family:inherit;
}
.buscar-input:focus { outline:none; border-color:var(--primario); }
.buscar-icono {
    position:absolute; left:.75rem; top:50%; transform:translateY(-50%);
    color:var(--texto-3); pointer-events:none;
}

/* Chips de cursos */
.cursos-chips { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:1.25rem; }
.curso-chip {
    display:inline-flex; align-items:center; gap:.3rem;
    padding:.3rem .75rem; border-radius:20px; border:1px solid var(--borde);
    font-size:.8rem; font-weight:500; text-decoration:none;
    color:var(--texto-2); background:#fff; cursor:pointer;
    transition:background .12s, border-color .12s, color .12s;
}
.curso-chip:hover    { background:var(--fondo); border-color:#94a3b8; }
.curso-chip.activo   { background:var(--primario); border-color:var(--primario); color:#fff; font-weight:600; }
.cursos-vacio        { font-size:.85rem; color:var(--texto-3); font-style:italic; }

/* Lista de alumnos */
.alumnos-lista       { display:flex; flex-direction:column; gap:.3rem; }
.alumno-busq-item {
    display:flex; align-items:center; gap:.75rem;
    padding:.5rem .75rem; border-radius:9px;
    border:1px solid var(--borde); background:#fff;
    text-decoration:none; color:var(--texto);
    transition:box-shadow .12s, border-color .12s;
}
.alumno-busq-item:hover { box-shadow:0 2px 8px rgba(0,0,0,.07); border-color:#cbd5e1; }
.alumno-busq-avatar {
    width:32px; height:32px; border-radius:50%; flex-shrink:0;
    background:var(--primario-bg); color:var(--primario);
    display:flex; align-items:center; justify-content:center;
    font-size:.82rem; font-weight:700;
}
.alumno-busq-nombre  { font-size:.86rem; font-weight:500; flex:1; }
.alumno-busq-ver {
    font-size:.73rem; color:var(--primario);
    display:flex; align-items:center; gap:.2rem;
}
.alumno-busq-acciones { display:flex; align-items:center; gap:.4rem; flex-shrink:0; margin-left:auto; }
.btn-adiv-mini {
    display:inline-flex; align-items:center; justify-content:center;
    width:22px; height:22px; border-radius:6px;
    background:#fef3c7; border:1px solid #fbbf24; color:#92400e;
    text-decoration:none; flex-shrink:0;
    transition:background .12s;
}
.btn-adiv-mini:hover { background:#fde68a; }

/* Estado vacío */
.buscar-hint {
    text-align:center; padding:2.5rem 1rem;
    color:var(--texto-3); font-size:.88rem;
}
.buscar-sin-resultados {
    padding:.75rem .9rem; font-size:.82rem;
    color:var(--texto-3); font-style:italic;
    display:none;
}
CSS;
$mainClase = 'buscar-wrap';
require __DIR__ . '/../layouts/cabecera.php';
?>
<h2 style="font-size:1.1rem;font-weight:700;margin:0 0 1.25rem">Alumnos</h2>

    <!-- Buscador -->
    <div class="buscar-box">
        <svg class="buscar-icono" width="16" height="16" fill="none" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/>
            <path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <input type="text" id="buscar-input" class="buscar-input"
               placeholder="Buscar alumno por nombre…"
               oninput="filtrar()"
               autocomplete="off">
    </div>

    <!-- Chips de curso -->
    <?php if (empty($cursos)): ?>
    <p class="cursos-vacio">No hay cursos disponibles para este año.</p>
    <?php else: ?>
    <div class="cursos-chips">
        <?php if ($cursoFiltro > 0): ?>
        <a href="/alumnos/buscar" class="curso-chip">
            <svg width="11" height="11" fill="none" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            Todos
        </a>
        <?php endif; ?>
        <?php foreach ($cursos as $c): ?>
        <?php $etiq = seccionCorta($c['grado_nombre'], $c['seccion'], $c['especialidad_nombre'] ?: null); ?>
        <a href="/alumnos/buscar?curso_id=<?= (int)$c['curso_id'] ?>"
           class="curso-chip <?= $cursoFiltro === (int)$c['curso_id'] ? 'activo' : '' ?>">
            <?= htmlspecialchars($etiq) ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Resultados de búsqueda global (se rellena por JS) -->
    <div class="alumnos-lista" id="res-global" style="display:none"></div>
    <div class="buscar-sin-resultados" id="sin-res-global" style="display:none">No se encontraron alumnos con ese nombre.</div>

    <!-- Lista de alumnos del curso seleccionado -->
    <?php if ($cursoFiltro > 0): ?>
    <?php if (empty($alumnos)): ?>
    <div class="buscar-hint" id="hint-curso">Sin alumnos en este curso.</div>
    <?php else: ?>
    <div class="alumnos-lista" id="lista-alumnos">
        <?php foreach ($alumnos as $al): ?>
        <?php
            $inicial = mb_strtoupper(mb_substr($al['nombre'], 0, 1, 'UTF-8'), 'UTF-8');
            $alId    = (int)$al['id'];
            $adivIdItem = $adivPorAlumno[$alId] ?? null;
        ?>
        <div class="alumno-busq-item" style="cursor:pointer"
             onclick="window.location='/alumnos/resumen?id=<?= $alId ?>'"
             data-nombre="<?= htmlspecialchars(mb_strtolower($al['nombre'])) ?>">
            <div class="alumno-busq-avatar"><?= htmlspecialchars($inicial) ?></div>
            <span class="alumno-busq-nombre"><?= htmlspecialchars($al['nombre']) ?></span>
            <div class="alumno-busq-acciones">
                <span class="alumno-busq-ver">
                    Ver resumen
                    <svg width="11" height="11" fill="none" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <?php if ($adivIdItem): ?>
                <a href="/adiversidad/ver?id=<?= $adivIdItem ?>"
                   class="btn-adiv-mini" title="Atención a la Diversidad"
                   onclick="event.stopPropagation()">
                    <svg width="11" height="11" fill="none" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M12 7v5l3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="buscar-sin-resultados" id="sin-resultados">No se encontraron alumnos con ese nombre.</div>
    <?php endif; ?>
    <?php else: ?>
    <div class="buscar-hint" id="hint-curso">Seleccioná un curso para ver sus alumnos.</div>
    <?php endif; ?>

</main>
</div>

<script>
var TODOS = <?= json_encode($todosAlumnos, JSON_UNESCAPED_UNICODE) ?>;

function norm(s) {
    return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
}

function esc(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function filtrar() {
    var q      = document.getElementById('buscar-input').value.trim();
    var qNorm  = norm(q);
    var global = document.getElementById('res-global');
    var sinG   = document.getElementById('sin-res-global');
    var lista  = document.getElementById('lista-alumnos');
    var sinL   = document.getElementById('sin-resultados');
    var hint   = document.getElementById('hint-curso');

    if (q.length >= 2) {
        // Búsqueda global: ocultar lista del curso y hint
        if (lista) lista.style.display = 'none';
        if (sinL)  sinL.style.display  = 'none';
        if (hint)  hint.style.display  = 'none';

        var palabras = qNorm.split(/\s+/).filter(Boolean);
        var matches  = TODOS.filter(function(a) {
            var n = norm(a.nombre);
            return palabras.every(function(p) { return n.includes(p); });
        });

        global.innerHTML = '';
        if (matches.length === 0) {
            global.style.display = 'none';
            sinG.style.display   = '';
        } else {
            sinG.style.display   = 'none';
            global.style.display = '';
            matches.forEach(function(a) {
                var ini = a.nombre.charAt(0).toUpperCase();
                var el  = document.createElement('div');
                el.className   = 'alumno-busq-item';
                el.style.cursor = 'pointer';
                el.onclick = function() { window.location = '/alumnos/resumen?id=' + a.id; };
                var adivBtn = a.adiv_id
                    ? '<a href="/adiversidad/ver?id=' + a.adiv_id + '" class="btn-adiv-mini" title="Atención a la Diversidad" onclick="event.stopPropagation()">'
                      + '<svg width="11" height="11" fill="none" viewBox="0 0 24 24">'
                      + '<circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/>'
                      + '<path d="M12 7v5l3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
                      + '</svg></a>'
                    : '';
                el.innerHTML =
                    '<div class="alumno-busq-avatar">' + esc(ini) + '</div>'
                  + '<span class="alumno-busq-nombre">' + esc(a.nombre) + '</span>'
                  + '<span class="alumno-busq-badge" style="font-size:.72rem;color:var(--texto-3);flex-shrink:0">' + esc(a.etiq) + '</span>'
                  + '<div class="alumno-busq-acciones">'
                  + '<span class="alumno-busq-ver">Ver resumen '
                  + '<svg width="11" height="11" fill="none" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
                  + '</span>' + adivBtn + '</div>';
                global.appendChild(el);
            });
        }
    } else {
        // Sin búsqueda: restaurar estado normal
        global.style.display = 'none';
        sinG.style.display   = 'none';
        if (lista) lista.style.display = '';
        if (sinL)  sinL.style.display  = 'none';
        if (hint)  hint.style.display  = '';

        // Filtrar dentro del curso si hay texto parcial
        if (lista && q.length > 0) {
            var items = lista.querySelectorAll('.alumno-busq-item');
            var vis = 0;
            items.forEach(function(el) {
                var ok = norm(el.dataset.nombre).includes(qNorm);
                el.style.display = ok ? '' : 'none';
                if (ok) vis++;
            });
            if (sinL) sinL.style.display = (items.length > 0 && vis === 0) ? '' : 'none';
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var inp = document.getElementById('buscar-input');
    if (inp) inp.focus();
});
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
