<?php
$esEdicion = isset($usuario) && $usuario !== null;
$accion    = $esEdicion ? '/usuarios/editar' : '/usuarios/crear';
$v         = $usuario ?? [];
$titulo = (isset($usuario) ? 'Editar' : 'Nuevo') . ' usuario';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2><?= $esEdicion ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
        <a href="/usuarios" class="gapi-btn-secundario">Cancelar</a>
    </div>
    <div class="card" style="max-width:520px">
        <form method="POST" action="<?= $accion ?>">
            <?php if ($esEdicion): ?>
            <input type="hidden" name="id" value="<?= $v['id'] ?>">
            <?php endif; ?>

            <div class="campos-dobles">
                <div class="campo">
                    <label>Nombre</label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($v['nombre'] ?? '') ?>" required>
                </div>
                <div class="campo">
                    <label>Apellido</label>
                    <input type="text" name="apellido" value="<?= htmlspecialchars($v['apellido'] ?? '') ?>" required>
                </div>
            </div>
            <div class="campo">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($v['email'] ?? '') ?>" required>
            </div>
            <div class="campo">
                <label>Rol</label>
                <select name="rol_id" required>
                    <option value="">— Seleccioná un rol —</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= ($v['rol_id'] ?? 0) == $r['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['nombre']) ?>
                        <?php if ($r['descripcion']): ?>— <?= htmlspecialchars($r['descripcion']) ?><?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <small>Solo aparecen los roles que podés asignar según tu jerarquía.</small>
            </div>

            <?php if (!$esEdicion): ?>
            <div class="campo">
                <label>Contraseña inicial (mínimo 8 caracteres)</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </div>
            <?php else: ?>
            <div class="campo">
                <label>Estado</label>
                <select name="activo">
                    <option value="1" <?= ($v['activo'] ?? 1) == 1 ? 'selected' : '' ?>>Activo</option>
                    <option value="0" <?= ($v['activo'] ?? 1) == 0 ? 'selected' : '' ?>>Inactivo</option>
                </select>
            </div>
            <?php endif; ?>

            <button type="submit" class="gapi-btn-primario">
                <?= $esEdicion ? 'Guardar cambios' : 'Crear usuario' ?>
            </button>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
