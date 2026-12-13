<?php
$titulo = 'Usuarios';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Usuarios</h2>
        <a href="/usuarios/crear" class="gapi-btn-primario">+ Nuevo usuario</a>
    </div>

    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
                <tr class="<?= $u['activo'] ? '' : 'fila-inactiva' ?>">
                    <td><?= htmlspecialchars($u['apellido'] . ', ' . $u['nombre']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge"><?= htmlspecialchars($u['rol_nombre']) ?></span></td>
                    <td><?= $u['activo'] ? '<span class="badge badge-verde">Activo</span>' : '<span class="badge badge-gris">Inactivo</span>' ?></td>
                    <td class="acciones">
                        <a href="/usuarios/editar?id=<?= $u['id'] ?>" class="gapi-btn-mini">Editar</a>
                        <?php if ($u['id'] !== $_SESSION['profesor_id']): ?>
                        <form method="POST" action="/usuarios/toggle-activo" style="display:inline">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="gapi-btn-mini <?= $u['activo'] ? 'btn-peligro' : '' ?>">
                                <?= $u['activo'] ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($usuarios)): ?>
                <tr><td colspan="5" class="celda-vacia">No hay usuarios registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
