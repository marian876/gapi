<?php
$titulo = 'Cursos';
$css = <<<'CSS'
.ciclo-bloque { margin-bottom:2rem; }
.ciclo-titulo { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:var(--texto-3); margin-bottom:.75rem; }
.grado-fila   { background:#fff; border:1px solid var(--borde); border-radius:var(--radio-lg); padding:.9rem 1.1rem; margin-bottom:.5rem; }
.grado-nombre { font-size:.9rem; font-weight:600; color:var(--texto); }
.esp-grupo    { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; margin-top:.35rem; }
.esp-label    { font-size:.75rem; color:var(--texto-2); font-weight:600; min-width:210px; }
.secciones-lista { display:flex; gap:.4rem; flex-wrap:wrap; align-items:center; flex:1; }
.chip-seccion {
    display:inline-flex; align-items:center; gap:.3rem;
    background:var(--primario-cl); color:var(--primario);
    border:1px solid var(--primario-brd); border-radius:999px;
    padding:.2rem .75rem; font-size:.8rem; font-weight:600;
    text-decoration:none;
}
.chip-seccion.sin-asig { background:#f1f5f9; color:var(--texto-3); border-color:var(--borde); }
.chip-agregar {
    display:inline-flex; align-items:center; gap:.2rem;
    background:#fff; border:1px dashed #cbd5e1; border-radius:999px;
    padding:.2rem .7rem; font-size:.78rem; color:var(--texto-3);
    text-decoration:none;
}
.chip-agregar:hover { border-color:var(--primario); color:var(--primario); }
.grado-fila-eeb { display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; }
.cursos-toolbar { display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <?php
    $anioIdBase = (int)($anioSeleccionado['id'] ?? 0);
    $urlCursos  = '/cursos' . ($anioIdBase ? "?anio_id=$anioIdBase" : '');
    ?>

    <div class="pagina-header">
        <h2>Cursos</h2>
        <div class="cursos-toolbar">
            <?php if (!empty($anios)): ?>
            <form method="GET" action="/cursos" style="display:flex;align-items:center;gap:.5rem">
                <select name="anio_id" onchange="this.form.submit()" style="font-size:.85rem;padding:.4rem .75rem;border:1px solid var(--borde);border-radius:var(--radio);background:#fff;">
                    <?php foreach ($anios as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= $anioIdBase == $a['id'] ? 'selected' : '' ?>>
                        <?= $a['anio'] ?><?= $a['activo'] ? ' (activo)' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php endif; ?>

            <a href="/cursos/anio/nueva" class="gapi-btn-secundario">+ Año académico</a>
            <?php if ($anioActivo && $this->esAdmin()): ?>
            <a href="/cursos/anio/cerrar" class="gapi-btn-secundario" title="Respaldo, paso de grado y año nuevo">Cerrar <?= (int)$anioActivo['anio'] ?>…</a>
            <?php endif; ?>

            <?php if (!empty($anios) && count($anios) > 1 && $anioSeleccionado): ?>
            <a href="/cursos/anio/copiar-form?anio_id=<?= $anioIdBase ?>" class="gapi-btn-secundario">Copiar de otro año</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($anioSeleccionado)): ?>
    <div style="text-align:center;color:var(--texto-3);padding:3rem;font-size:.95rem">
        No hay años académicos configurados.<br>
        <a href="/cursos/anio/nueva" class="gapi-btn-primario" style="margin-top:1rem;display:inline-block">Crear primer año</a>
    </div>

    <?php else:
        $ordenCiclos    = ['EEB 1','EEB 2','EEB 3','Educación Media'];
        $gradosPorCiclo = [];
        foreach ($grados as $g) {
            $gradosPorCiclo[$g['ciclo']][] = $g;
        }

        foreach ($ordenCiclos as $ciclo):
            $esEM = ($ciclo === 'Educación Media');

            // Siempre iterar sobre TODOS los grados del ciclo,
            // combinando con las secciones que ya existen
            $gradosBrutos = $gradosPorCiclo[$ciclo] ?? [];
            if (empty($gradosBrutos)) continue;
            usort($gradosBrutos, fn($a,$b) => $a['orden'] <=> $b['orden']);

            $gradosDelCiclo = [];
            foreach ($gradosBrutos as $g) {
                if (isset($estructura[$ciclo][$g['id']])) {
                    $gradosDelCiclo[] = $estructura[$ciclo][$g['id']];
                } else {
                    $gradosDelCiclo[] = [
                        'id'     => $g['id'],
                        'nombre' => $g['nombre'],
                        'ciclo'  => $g['ciclo'],
                        'orden'  => $g['orden'],
                        'cursos' => [],
                    ];
                }
            }
    ?>
    <div class="ciclo-bloque">
        <p class="ciclo-titulo"><?= htmlspecialchars($ciclo) ?></p>

        <?php foreach ($gradosDelCiclo as $grado):
            $cursos   = $grado['cursos'] ?? [];
            $urlNueva = '/cursos/secciones/nueva?grado_id=' . $grado['id'] . '&anio_id=' . $anioIdBase;
        ?>

        <?php if ($esEM): ?>
        <?php
            $porEsp = [];
            foreach ($cursos as $c) {
                $eid = (int)($c['especialidad_id'] ?? 0);
                $porEsp[$eid] ??= ['nombre' => $c['especialidad_nombre'] ?? '—', 'cursos' => []];
                $porEsp[$eid]['cursos'][] = $c;
            }
        ?>
        <div class="grado-fila">
            <div class="grado-nombre"><?= htmlspecialchars($grado['nombre']) ?></div>
            <?php if (empty($porEsp)): ?>
            <div style="margin-top:.4rem">
                <a href="<?= $urlNueva ?>" class="chip-agregar">+ bachillerato / sección</a>
            </div>
            <?php else: ?>
            <?php foreach ($porEsp as $eid => $grupo): ?>
            <div class="esp-grupo">
                <span class="esp-label"><?= htmlspecialchars($grupo['nombre']) ?></span>
                <div class="secciones-lista">
                    <?php foreach ($grupo['cursos'] as $c): ?>
                    <?php $n = count($c['asignaciones']); ?>
                    <a href="/cursos/ver?id=<?= $c['id'] ?>"
                       class="chip-seccion <?= $n ? '' : 'sin-asig' ?>"
                       title="<?= $n ? "$n materia(s)" : 'Sin asignaciones' ?>">
                        <?= htmlspecialchars($c['seccion']) ?>
                        <?php if ($n): ?><span style="font-size:.65rem;opacity:.7"><?= $n ?></span><?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:.4rem;border-top:1px dashed var(--borde);padding-top:.4rem">
                <a href="<?= $urlNueva ?>" class="chip-agregar">+ bachillerato / sección</a>
            </div>
            <?php endif; ?>
        </div>

        <?php else: ?>
        <div class="grado-fila grado-fila-eeb">
            <span class="grado-nombre" style="min-width:130px"><?= htmlspecialchars($grado['nombre']) ?></span>
            <div class="secciones-lista">
                <?php foreach ($cursos as $c): ?>
                <?php $n = count($c['asignaciones']); ?>
                <a href="/cursos/ver?id=<?= $c['id'] ?>"
                   class="chip-seccion <?= $n ? '' : 'sin-asig' ?>"
                   title="<?= $n ? "$n materia(s)" : 'Sin asignaciones' ?>">
                    <?= htmlspecialchars($c['seccion']) ?>
                    <?php if ($n): ?><span style="font-size:.65rem;opacity:.7"><?= $n ?></span><?php endif; ?>
                </a>
                <?php endforeach; ?>
                <a href="<?= $urlNueva ?>" class="chip-agregar">+ sección</a>
            </div>
        </div>
        <?php endif; ?>

        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
