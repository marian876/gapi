<?php
$titulo = 'Editar perfil';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Editar perfil</h2>
        <a href="/perfil" class="gapi-btn-secundario">Cancelar</a>
    </div>
    <div class="card" style="max-width:480px">
        <form method="POST" action="/perfil/editar">
            <div class="campo">
                <label>Nombre</label>
                <input type="text" name="nombre" value="<?= htmlspecialchars($profesor['nombre']) ?>" required>
            </div>
            <div class="campo">
                <label>Apellido</label>
                <input type="text" name="apellido" value="<?= htmlspecialchars($profesor['apellido']) ?>" required>
            </div>
            <div class="campo">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($profesor['email']) ?>" required>
            </div>
            <button type="submit" class="gapi-btn-primario">Guardar cambios</button>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
