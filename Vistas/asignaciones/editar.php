<?php
$titulo = 'Editar asignación';
$mainAttr = 'style="max-width:520px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <?php
    $anioId = (int)($_GET['anio_id'] ?? $asignacion['anio_academico_id'] ?? 0);
    $ciclo  = $asignacion['ciclo'];
    $espId  = (int)($asignacion['especialidad_id'] ?? 0);
    $tituloSeccion = seccionCorta($asignacion['grado_nombre'], $asignacion['seccion'], $asignacion['especialidad_nombre']);
    ?>

    <div class="pagina-header">
        <h2>Editar asignación</h2>
        <a href="/asignaciones?anio_id=<?= $anioId ?>" class="gapi-btn-secundario">Cancelar</a>
    </div>

    <div class="card">
        <form method="POST" action="/asignaciones/editar">
            <input type="hidden" name="id"      value="<?= $asignacion['id'] ?>">
            <input type="hidden" name="anio_id" value="<?= $anioId ?>">

            <div class="campo">
                <label>Sección</label>
                <input type="text" value="<?= htmlspecialchars($tituloSeccion) ?> — <?= $asignacion['anio'] ?>" disabled
                       style="background:#f8fafc;color:var(--texto-2)">
            </div>

            <div class="campo">
                <label>Materia <span style="color:var(--peligro)">*</span></label>
                <select name="materia_id" required>
                    <option value="">— Seleccioná —</option>
                    <?php foreach ($materias as $m): ?>
                    <?php
                        $mCiclo = $m['ciclo'];
                        $mEsp   = (int)($m['especialidad_id'] ?? 0);
                        // Mostrar solo materias del mismo ciclo (y bachillerato si es EM)
                        $visible = ($mCiclo === $ciclo) &&
                            ($ciclo !== 'Educación Media' || $mEsp === 0 || $mEsp === $espId);
                        if (!$visible) continue;
                    ?>
                    <option value="<?= $m['id'] ?>" <?= $m['id'] == $asignacion['materia_id'] ? 'selected' : '' ?>>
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
                    <option value="<?= $p['id'] ?>" <?= $p['id'] == $asignacion['profesor_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($p['apellido'] . ', ' . $p['nombre']) ?>
                        — <span style="color:var(--texto-3)"><?= htmlspecialchars($p['rol_nombre']) ?></span>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex;gap:.75rem;margin-top:1rem">
                <a href="/asignaciones?anio_id=<?= $anioId ?>" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">Guardar cambios</button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
