<?php
$titulo = 'ADiversidad';
$css = <<<'CSS'
.adiv-wrap { max-width:720px; }

/* Chips de sección */
.chips-row { display:flex; flex-wrap:wrap; gap:.4rem; margin-bottom:1.1rem; }
.chip {
    display:inline-flex; align-items:center; gap:.3rem;
    padding:.28rem .75rem; border-radius:20px;
    border:1px solid var(--borde); font-size:.8rem; font-weight:500;
    text-decoration:none; color:var(--texto-2); background:#fff;
    transition:background .12s, border-color .12s, color .12s;
    cursor:pointer;
}
.chip:hover   { background:var(--fondo); border-color:#94a3b8; }
.chip.activo  { background:var(--primario); border-color:var(--primario); color:#fff; font-weight:600; }

/* Buscador */
.buscar-box { position:relative; margin-bottom:1.1rem; }
.buscar-input {
    width:100%; box-sizing:border-box;
    padding:.55rem .9rem .55rem 2.3rem;
    border:1px solid var(--borde); border-radius:10px;
    font-size:.88rem; background:#fff; color:var(--texto);
    font-family:inherit;
    transition:border-color .15s;
}
.buscar-input:focus { outline:none; border-color:var(--primario); }
.buscar-icono { position:absolute; left:.72rem; top:50%; transform:translateY(-50%); color:var(--texto-3); pointer-events:none; }

/* Lista de alumnos */
.alumnos-lista { display:flex; flex-direction:column; gap:.3rem; }
.adiv-item {
    display:flex; align-items:center; gap:.75rem;
    padding:.55rem .8rem; border-radius:9px;
    border:1px solid var(--borde); background:#fff;
    text-decoration:none; color:var(--texto);
    transition:box-shadow .12s, border-color .12s;
}
.adiv-item:hover { box-shadow:0 2px 8px rgba(0,0,0,.07); border-color:#cbd5e1; }
.adiv-avatar {
    width:34px; height:34px; border-radius:50%; flex-shrink:0;
    background:#fef3c7; color:#d97706;
    display:flex; align-items:center; justify-content:center;
    font-size:.82rem; font-weight:700;
}
.adiv-nombre { flex:1; font-size:.86rem; font-weight:500; }
.adiv-badge  {
    font-size:.7rem; font-weight:600; padding:.18rem .5rem;
    border-radius:6px; background:var(--fondo); color:var(--texto-3);
    white-space:nowrap;
}
.adiv-acciones { display:flex; align-items:center; gap:.4rem; flex-shrink:0; margin-left:auto; }
.adiv-ver {
    font-size:.73rem; color:var(--primario);
    display:flex; align-items:center; gap:.2rem;
}
.btn-del-adiv {
    background:none; border:none; cursor:pointer;
    color:var(--texto-3); padding:.25rem; border-radius:5px;
    display:flex; align-items:center;
    transition:color .12s;
}
.btn-del-adiv:hover { color:var(--peligro); }
.pista {
    text-align:center; padding:2.5rem 1rem;
    color:var(--texto-3); font-size:.88rem;
}
.sin-res { padding:.75rem .9rem; font-size:.82rem; color:var(--texto-3); font-style:italic; display:none; }

/* Flash */
.flash { padding:.6rem 1rem; border-radius:8px; margin-bottom:1rem; font-size:.85rem; }
.flash-ok    { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
.flash-error { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
CSS;
$mainClase = 'adiv-wrap';
require __DIR__ . '/../layouts/cabecera.php';
?>
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.1rem; flex-wrap:wrap; gap:.6rem;">
        <h2 style="margin:0; font-size:1.1rem; font-weight:700;">ADiversidad</h2>
        <?php if ($this->tienePermiso('gestionar_cursos') || $this->tienePermiso('acceder_proceso')): ?>
        <a href="/adiversidad/importar" style="font-size:.8rem; color:var(--primario); text-decoration:none; display:flex; align-items:center; gap:.3rem;">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            Importar PDF
        </a>
        <?php endif; ?>
    </div>

    <?php if ($flash): ?>
    <div class="flash flash-<?= htmlspecialchars($flash['tipo']) ?>"><?= htmlspecialchars($flash['mensaje']) ?></div>
    <?php endif; ?>

    <?php
    // Fallback cuando no hay datos reales vinculados (nombres según DB)
    $gradoNombres = [
        1 => '1° Curso',  2 => '2° Curso', 3 => '3° Curso',
        7 => '7° Grado',  8 => '8° Grado', 9 => '9° Grado',
    ];
    // Construye la etiqueta de sección usando datos reales de cursos si están disponibles
    $etiqSeccion = function(array $row) use ($gradoNombres): string {
        if (!empty($row['grado_nombre_real']) && !empty($row['seccion_real'])) {
            return htmlspecialchars(seccionCorta($row['grado_nombre_real'], $row['seccion_real'], $row['bachillerato_real'] ?: null));
        }
        $gn = $gradoNombres[(int)$row['grado']] ?? ((string)(int)$row['grado'] . '°');
        return htmlspecialchars($gn . ' ' . $row['seccion']);
    };
    ?>

    <!-- Chips por sección -->
    <?php if (!empty($secciones)): ?>
    <div class="chips-row">
        <?php if ($gradoFiltro > 0 || $seccionFiltro !== ''): ?>
        <a href="/adiversidad" class="chip">
            <svg width="10" height="10" fill="none" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            Todos
        </a>
        <?php endif; ?>
        <?php foreach ($secciones as $s): ?>
        <?php
        $etiq  = $etiqSeccion($s);
        $href  = '/adiversidad?grado=' . (int)$s['grado'] . '&seccion=' . urlencode($s['seccion']);
        $activo = ($gradoFiltro === (int)$s['grado'] && $seccionFiltro === $s['seccion']);
        ?>
        <a href="<?= $href ?>" class="chip <?= $activo ? 'activo' : '' ?>"><?= $etiq ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Buscador -->
    <?php if (!empty($registros)): ?>
    <div class="buscar-box">
        <svg class="buscar-icono" width="15" height="15" fill="none" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="8" stroke="currentColor" stroke-width="2"/>
            <path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <input type="text" id="buscar" class="buscar-input" placeholder="Buscar alumno por nombre…"
               oninput="filtrar()" autocomplete="off">
    </div>

    <div class="alumnos-lista" id="lista">
        <?php foreach ($registros as $r): ?>
        <?php
        $inicial = mb_strtoupper(mb_substr($r['nombre_pdf'], 0, 1, 'UTF-8'), 'UTF-8');
        $badge   = $etiqSeccion($r);
        ?>
        <div class="adiv-item" style="cursor:pointer"
             onclick="window.location='/adiversidad/ver?id=<?= (int)$r['id'] ?>'"
             data-nombre="<?= htmlspecialchars(mb_strtolower($r['nombre_pdf'])) ?>">
            <div class="adiv-avatar"><?= htmlspecialchars($inicial) ?></div>
            <span class="adiv-nombre"><?= htmlspecialchars($r['nombre_pdf']) ?></span>
            <span class="adiv-badge"><?= $badge ?></span>
            <div class="adiv-acciones">
                <span class="adiv-ver">
                    Ver
                    <svg width="11" height="11" fill="none" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <?php if ($this->tienePermiso('gestionar_cursos') || $this->tienePermiso('acceder_proceso')): ?>
                <form method="post" action="/adiversidad/eliminar" style="margin:0"
                      onsubmit="event.stopPropagation(); return confirm('¿Eliminar el registro de <?= htmlspecialchars(addslashes($r['nombre_pdf'])) ?> y todos sus informes?')">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <?php if ($gradoFiltro > 0): ?>
                    <input type="hidden" name="grado" value="<?= $gradoFiltro ?>">
                    <input type="hidden" name="seccion" value="<?= htmlspecialchars($seccionFiltro) ?>">
                    <?php endif; ?>
                    <button type="submit" class="btn-del-adiv" title="Eliminar registro"
                            onclick="event.stopPropagation()">
                        <svg width="13" height="13" fill="none" viewBox="0 0 24 24">
                            <polyline points="3 6 5 6 21 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="sin-res" id="sin-res">No se encontraron alumnos con ese nombre.</div>

    <?php elseif (empty($secciones)): ?>
    <div class="pista">
        <?php if ($this->tienePermiso('gestionar_cursos') || $this->tienePermiso('acceder_proceso')): ?>
        No hay alumnos cargados. <a href="/adiversidad/importar" style="color:var(--primario)">Importar PDF</a>
        <?php else: ?>
        No hay alumnos de ADiversidad cargados para este año.
        <?php endif; ?>
    </div>
    <?php else: ?>
    <div class="pista">Sin alumnos en esta sección.</div>
    <?php endif; ?>

</main>
</div>

<script>
function filtrar() {
    var q     = document.getElementById('buscar').value.toLowerCase().trim();
    var items = document.querySelectorAll('#lista .adiv-item');
    var vis   = 0;
    items.forEach(function(el) {
        var ok = !q || el.dataset.nombre.includes(q);
        el.style.display = ok ? '' : 'none';
        if (ok) vis++;
    });
    var sr = document.getElementById('sin-res');
    if (sr) sr.style.display = (items.length > 0 && vis === 0) ? '' : 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    var inp = document.getElementById('buscar');
    if (inp) inp.focus();
});
</script>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
