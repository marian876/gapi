<?php
$accion = $rol ? '/roles/editar' : '/roles/crear';
$titulo = ($rol ? 'Editar' : 'Nuevo') . ' rol';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2><?= $rol ? 'Editar rol' : 'Nuevo rol' ?></h2>
        <a href="/roles" class="gapi-btn-secundario">Cancelar</a>
    </div>
    <div class="card" style="max-width:460px">
        <form method="POST" action="<?= $accion ?>">
            <?php if ($rol): ?><input type="hidden" name="id" value="<?= $rol['id'] ?>"><?php endif; ?>
            <div class="campo">
                <label>Nombre del rol</label>
                <input type="text" name="nombre" value="<?= htmlspecialchars($rol['nombre'] ?? '') ?>" required>
            </div>
            <div class="campo">
                <label>Descripción (opcional)</label>
                <input type="text" name="descripcion" value="<?= htmlspecialchars($rol['descripcion'] ?? '') ?>">
            </div>
            <div class="campo">
                <label>Nivel de jerarquía</label>
                <input type="number" name="nivel_jerarquia" min="1" max="99"
                       value="<?= $rol['nivel_jerarquia'] ?? '' ?>" required>
                <small>1 = nivel más alto (administrador). Valores mayores = menos privilegios.</small>
            </div>
            <?php if ($rol): ?>
            <div class="campo">
                <label>Estado</label>
                <select name="activo">
                    <option value="1" <?= ($rol['activo'] ?? 1) ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= !($rol['activo'] ?? 1) ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>
            <button type="submit" class="gapi-btn-primario"><?= $rol ? 'Guardar cambios' : 'Crear rol' ?></button>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
