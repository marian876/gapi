<?php
$titulo = 'Mi perfil';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Mi perfil</h2>
        <a href="/perfil/editar" class="gapi-btn-primario">Editar perfil</a>
    </div>

    <div class="card" style="max-width:500px">
        <div class="perfil-avatar">
            <?= htmlspecialchars(mb_strtoupper(mb_substr($profesor['nombre'], 0, 1) . mb_substr($profesor['apellido'], 0, 1))) ?>
        </div>
        <table class="tabla-detalle">
            <tr><th>Nombre</th><td><?= htmlspecialchars($profesor['nombre']) ?></td></tr>
            <tr><th>Apellido</th><td><?= htmlspecialchars($profesor['apellido']) ?></td></tr>
            <tr><th>Email</th><td><?= htmlspecialchars($profesor['email']) ?></td></tr>
            <tr><th>Rol</th><td><?= htmlspecialchars($profesor['rol_nombre']) ?></td></tr>
            <tr><th>Estado</th><td><?= $profesor['activo'] ? 'Activo' : 'Inactivo' ?></td></tr>
        </table>

        <?php if (!empty($materias)): ?>
        <h3 style="margin-top:1.5rem">Mis materias</h3>
        <ul class="lista-simple">
            <?php foreach ($materias as $m): ?>
            <li><?= htmlspecialchars($m['nombre']) ?> <span class="badge"><?= htmlspecialchars($m['ciclo']) ?></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <div style="margin-top:1.5rem">
            <a href="/perfil/contrasena" class="gapi-btn-secundario">Cambiar contraseña</a>
        </div>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
