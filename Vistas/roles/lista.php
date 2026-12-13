<?php
$titulo = 'Roles';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Roles del sistema</h2>
        <a href="/roles/crear" class="gapi-btn-primario">+ Nuevo rol</a>
    </div>

    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Descripción</th>
                    <th>Jerarquía</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($roles as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['nombre']) ?></td>
                    <td><?= htmlspecialchars($r['descripcion'] ?? '—') ?></td>
                    <td><span class="badge">Nivel <?= $r['nivel_jerarquia'] ?></span></td>
                    <td><?= $r['activo'] ? '<span class="badge badge-verde">Activo</span>' : '<span class="badge badge-gris">Inactivo</span>' ?></td>
                    <td class="acciones">
                        <a href="/roles/editar?id=<?= $r['id'] ?>" class="gapi-btn-mini">Editar</a>
                        <?php if (in_array('gestionar_permisos', $_SESSION['permisos'] ?? [])): ?>
                        <a href="/roles/permisos?id=<?= $r['id'] ?>" class="gapi-btn-mini">Permisos</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="nota-ayuda">El nivel de jerarquía define quién puede crear a quién: nivel 1 (más alto) puede crear cualquier rol con nivel mayor.</p>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
