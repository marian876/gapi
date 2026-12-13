<?php
$titulo = 'Editar sección';
$mainAttr = 'style="max-width:480px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <?php
    $anioId  = (int) ($_GET['anio_id'] ?? $curso['anio_academico_id'] ?? 0);
    $esEM    = ($curso['grado_ciclo'] === 'Educación Media');
    $urlVer  = '/cursos/ver?id=' . $curso['id'];
    ?>

    <div class="pagina-header">
        <h2>Editar sección</h2>
        <a href="<?= $urlVer ?>" class="gapi-btn-secundario">Cancelar</a>
    </div>

    <div class="card">
        <form method="POST" action="/cursos/secciones/editar">
            <input type="hidden" name="id"      value="<?= $curso['id'] ?>">
            <input type="hidden" name="anio_id" value="<?= $anioId ?>">

            <div class="campo">
                <label>Grado</label>
                <input type="text"
                       value="<?= htmlspecialchars($curso['grado_nombre']) ?> — <?= htmlspecialchars($curso['grado_ciclo']) ?>"
                       disabled style="background:#f8fafc;color:var(--texto-2)">
            </div>

            <div class="campo">
                <label>Año académico</label>
                <input type="text" value="<?= $curso['anio'] ?>" disabled
                       style="background:#f8fafc;color:var(--texto-2)">
            </div>

            <?php if ($esEM): ?>
            <div class="campo">
                <label>Bachillerato <span style="color:var(--peligro)">*</span></label>
                <select name="especialidad_id" required>
                    <option value="">— Seleccioná —</option>
                    <?php foreach ($bachilleratos as $b): ?>
                    <option value="<?= $b['id'] ?>"
                        <?= $b['id'] == $curso['especialidad_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="campo">
                <label>Letra de sección <span style="color:var(--peligro)">*</span></label>
                <input type="text" name="seccion" maxlength="3" required
                       value="<?= htmlspecialchars($curso['seccion']) ?>"
                       style="text-transform:uppercase;font-size:1.3rem;text-align:center;letter-spacing:.15em;max-width:120px">
            </div>

            <div style="display:flex;gap:.75rem;margin-top:1rem">
                <a href="<?= $urlVer ?>" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">Guardar cambios</button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
