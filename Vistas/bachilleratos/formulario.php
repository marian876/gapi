<?php
$titulo = ($bachillerato ? 'Editar' : 'Nuevo') . ' bachillerato';
$mainAttr = 'style="max-width:540px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2><?= $bachillerato ? 'Editar bachillerato' : 'Nuevo bachillerato' ?></h2>
        <a href="/bachilleratos" class="gapi-btn-secundario">Volver</a>
    </div>

    <div class="card">
        <form method="POST" action="<?= $bachillerato ? '/bachilleratos/editar' : '/bachilleratos/crear' ?>">
            <?php if ($bachillerato): ?>
            <input type="hidden" name="id" value="<?= $bachillerato['id'] ?>">
            <?php endif; ?>

            <div class="campo">
                <label>Nombre <span style="color:var(--peligro)">*</span></label>
                <input type="text" name="nombre"
                       value="<?= htmlspecialchars($bachillerato['nombre'] ?? '') ?>"
                       placeholder="Ej: Bachillerato en Informática" required maxlength="150">
            </div>

            <div class="campo">
                <label>Descripción</label>
                <input type="text" name="descripcion"
                       value="<?= htmlspecialchars($bachillerato['descripcion'] ?? '') ?>"
                       placeholder="Breve descripción (opcional)" maxlength="255">
            </div>

            <?php if ($bachillerato): ?>
            <div class="campo">
                <label class="permiso-item" style="cursor:pointer">
                    <input type="checkbox" name="activo" value="1" <?= $bachillerato['activo'] ? 'checked' : '' ?>>
                    <span><strong>Bachillerato activo</strong> — aparece disponible para nuevas secciones y materias</span>
                </label>
            </div>
            <?php endif; ?>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:.5rem">
                <a href="/bachilleratos" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">
                    <?= $bachillerato ? 'Guardar cambios' : 'Crear bachillerato' ?>
                </button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
