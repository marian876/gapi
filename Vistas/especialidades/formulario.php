<?php
$titulo = (isset($especialidad) ? 'Editar' : 'Nueva') . ' especialidad';
$mainAttr = 'style="max-width:540px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2><?= isset($especialidad) ? 'Editar especialidad' : 'Nueva especialidad' ?></h2>
        <a href="/especialidades" class="gapi-btn-secundario">Volver</a>
    </div>

    <div class="card">
        <form method="POST" action="<?= isset($especialidad) ? '/especialidades/editar' : '/especialidades/crear' ?>">
            <?php if (isset($especialidad)): ?>
            <input type="hidden" name="id" value="<?= $especialidad['id'] ?>">
            <?php endif; ?>

            <div class="campo">
                <label>Nombre <span style="color:var(--peligro)">*</span></label>
                <input type="text" name="nombre" value="<?= htmlspecialchars($especialidad['nombre'] ?? '') ?>"
                       placeholder="Ej: Bachillerato en Informática" required maxlength="150">
            </div>

            <div class="campo">
                <label>Descripción</label>
                <input type="text" name="descripcion" value="<?= htmlspecialchars($especialidad['descripcion'] ?? '') ?>"
                       placeholder="Breve descripción de la orientación" maxlength="255">
            </div>

            <?php if (isset($especialidad)): ?>
            <div class="campo">
                <label class="permiso-item" style="cursor:pointer">
                    <input type="checkbox" name="activo" value="1" <?= $especialidad['activo'] ? 'checked' : '' ?>>
                    <span><strong>Especialidad activa</strong> — aparece disponible para nuevas secciones</span>
                </label>
            </div>
            <?php endif; ?>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:.5rem">
                <a href="/especialidades" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">
                    <?= isset($especialidad) ? 'Guardar cambios' : 'Crear especialidad' ?>
                </button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
