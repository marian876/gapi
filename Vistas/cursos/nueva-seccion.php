<?php
$titulo = 'Nueva sección';
$mainAttr = 'style="max-width:480px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Nueva sección</h2>
        <a href="/cursos?anio_id=<?= $anioId ?>" class="gapi-btn-secundario">Volver</a>
    </div>

    <div class="card">
        <form method="POST" action="/cursos/secciones/crear">
            <input type="hidden" name="grado_id"          value="<?= $grado['id'] ?>">
            <input type="hidden" name="anio_academico_id" value="<?= $anioId ?>">

            <div class="campo">
                <label>Grado</label>
                <input type="text" value="<?= htmlspecialchars($grado['nombre']) ?> — <?= htmlspecialchars($grado['ciclo']) ?>" disabled style="background:#f8fafc;color:var(--texto-2)">
            </div>

            <div class="campo">
                <label>Año académico</label>
                <input type="text" value="<?= $anio['anio'] ?>" disabled style="background:#f8fafc;color:var(--texto-2)">
            </div>

            <?php if ($grado['ciclo'] === 'Educación Media'): ?>
            <div class="campo">
                <label>Bachillerato <span style="color:var(--peligro)">*</span></label>
                <select name="especialidad_id" required>
                    <option value="">— Seleccioná —</option>
                    <?php foreach ($bachilleratos as $b): ?>
                    <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="campo">
                <label>Letra de sección <span style="color:var(--peligro)">*</span></label>
                <input type="text" name="seccion" maxlength="3" placeholder="A" required
                       style="text-transform:uppercase;font-size:1.3rem;text-align:center;letter-spacing:.15em;max-width:120px">
                <small style="color:var(--texto-2)">Generalmente A, B, C...</small>
            </div>

            <div style="display:flex;gap:.75rem;margin-top:1rem">
                <a href="/cursos?anio_id=<?= $anioId ?>" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">Crear sección</button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
