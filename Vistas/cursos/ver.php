<?php
$titulo = (htmlspecialchars(seccionCorta($curso['grado_nombre'], $curso['seccion'], $curso['especialidad_nombre'] ?? null)));
$css = <<<'CSS'
.breadcrumb { display:flex; align-items:center; gap:.5rem; font-size:.85rem; color:var(--texto-2); margin-bottom:1.5rem; }
.breadcrumb a { color:var(--primario); text-decoration:none; }
.breadcrumb a:hover { text-decoration:underline; }
.breadcrumb-sep { color:var(--texto-3); }
.curso-header { display:flex; align-items:center; gap:1rem; margin-bottom:2rem; }
.curso-badge-ciclo { display:inline-block; background:#ede9fe; color:#6d28d9; border-radius:999px; padding:.2rem .75rem; font-size:.75rem; font-weight:700; }
.curso-titulo { font-size:1.5rem; font-weight:700; letter-spacing:-.02em; }
.curso-sub    { font-size:.875rem; color:var(--texto-2); margin-top:.2rem; }
.form-asig { background:#f8fafc; border:1px solid var(--borde); border-radius:var(--radio-lg); padding:1.1rem; margin-top:1.25rem; }
.form-asig-titulo { font-size:.8rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--texto-2); margin-bottom:.75rem; }
.form-asig-grid { display:grid; grid-template-columns:1fr 1fr auto; gap:.6rem; align-items:end; }
CSS;
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <?php
    $tieneEsp    = !empty($curso['especialidad_nombre']);
    $tituloCorto = htmlspecialchars(seccionCorta($curso['grado_nombre'], $curso['seccion'], $curso['especialidad_nombre'] ?? null));
    ?>
    <div class="breadcrumb">
        <a href="/cursos?anio_id=<?= $curso['anio_academico_id'] ?>">Cursos</a>
        <span class="breadcrumb-sep">›</span>
        <span><?= $tituloCorto ?> (<?= $curso['anio'] ?>)</span>
    </div>

    <div class="curso-header">
        <div>
            <span class="curso-badge-ciclo"><?= htmlspecialchars($curso['grado_ciclo']) ?></span>
            <?php if ($tieneEsp): ?>
            <span class="curso-badge-ciclo" style="background:#fef9c3;color:#92400e;margin-left:.4rem">
                <?= htmlspecialchars($curso['especialidad_nombre']) ?>
            </span>
            <?php endif; ?>
            <h2 class="curso-titulo" style="margin-top:.4rem">
                <?= htmlspecialchars(seccionCorta($curso['grado_nombre'], $curso['seccion'], $curso['especialidad_nombre'] ?? null)) ?>
            </h2>
            <p class="curso-sub">Año académico <?= $curso['anio'] ?></p>
        </div>
        <div style="margin-left:auto;display:flex;gap:.5rem;align-items:center">
            <a href="/cursos/secciones/editar?id=<?= $curso['id'] ?>&amp;anio_id=<?= $curso['anio_academico_id'] ?>"
               class="gapi-btn-mini gapi-btn-secundario">Editar sección</a>
            <form method="POST" action="/cursos/secciones/eliminar"
                  onsubmit="return confirm('¿Eliminar esta sección y todas sus asignaciones?')">
                <input type="hidden" name="id"      value="<?= $curso['id'] ?>">
                <input type="hidden" name="anio_id" value="<?= $curso['anio_academico_id'] ?>">
                <button type="submit" class="gapi-btn-mini btn-peligro">Eliminar sección</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="pagina-header" style="margin-bottom:1rem">
            <h3 style="font-size:1rem;font-weight:600">Asignaciones de materias</h3>
        </div>

        <?php if (empty($asignaciones)): ?>
        <p style="color:var(--texto-3);font-size:.9rem;padding:1rem 0">
            Todavía no hay materias asignadas a esta sección.
        </p>
        <?php else: ?>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Materia</th><th>Docente</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($asignaciones as $a): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($a['materia_nombre']) ?></strong></td>
                    <td><?= htmlspecialchars($a['profesor_nombre']) ?></td>
                    <td>
                        <form method="POST" action="/cursos/asignaciones/eliminar" style="display:inline">
                            <input type="hidden" name="id"       value="<?= $a['id'] ?>">
                            <input type="hidden" name="curso_id" value="<?= $curso['id'] ?>">
                            <button type="submit" class="gapi-btn-mini btn-peligro"
                                    onclick="return confirm('¿Quitar esta asignación?')">Quitar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php
        // Materias que ya están asignadas en esta sección
        $yaAsignadas = array_column($asignaciones, 'materia_id');
        $materiasDisponibles = array_filter($materias, fn($m) => !in_array($m['id'], $yaAsignadas));
        ?>

        <?php if (!empty($materiasDisponibles)): ?>
        <div class="form-asig">
            <p class="form-asig-titulo">+ Agregar asignación</p>
            <form method="POST" action="/cursos/asignaciones/crear">
                <input type="hidden" name="curso_id" value="<?= $curso['id'] ?>">
                <div class="form-asig-grid">
                    <div class="campo" style="margin:0">
                        <label>Materia</label>
                        <select name="materia_id" required>
                            <option value="">— Seleccioná —</option>
                            <?php foreach ($materiasDisponibles as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo" style="margin:0">
                        <label>Docente</label>
                        <select name="profesor_id" required>
                            <option value="">— Seleccioná —</option>
                            <?php foreach ($profesores as $p): ?>
                            <option value="<?= $p['id'] ?>">
                                <?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="campo" style="margin:0">
                        <label>&nbsp;</label>
                        <button type="submit" class="gapi-btn-primario">Asignar</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
