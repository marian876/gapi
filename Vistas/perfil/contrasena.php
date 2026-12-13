<?php
$titulo = 'Cambiar contraseña';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Cambiar contraseña</h2>
        <a href="/perfil" class="gapi-btn-secundario">Cancelar</a>
    </div>
    <div class="card" style="max-width:420px">
        <form method="POST" action="/perfil/contrasena">
            <div class="campo">
                <label>Contraseña actual</label>
                <input type="password" name="actual" required autocomplete="current-password">
            </div>
            <div class="campo">
                <label>Nueva contraseña (mínimo 8 caracteres)</label>
                <input type="password" name="nueva" required minlength="8" autocomplete="new-password">
            </div>
            <div class="campo">
                <label>Repetir nueva contraseña</label>
                <input type="password" name="confirmar" required autocomplete="new-password">
            </div>
            <button type="submit" class="gapi-btn-primario">Cambiar contraseña</button>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
