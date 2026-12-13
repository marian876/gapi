<?php
$titulo = 'Materias';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Materias</h2>
        <?php if (in_array('crear_materias', $_SESSION['permisos'] ?? [])): ?>
        <a href="/materias/crear" class="gapi-btn-primario">+ Nueva materia</a>
        <?php endif; ?>
    </div>
    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Ciclo</th>
                    <th>Umbral aprobación</th>
                    <th>Bachillerato</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($materias as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['nombre']) ?></td>
                    <td><span class="badge"><?= htmlspecialchars($m['ciclo']) ?></span></td>
                    <td><?= $m['porcentaje_umbral_aprobacion'] ?>%</td>
                    <td>
                        <?php if ($m['especialidad_nombre']): ?>
                            <span class="badge"><?= htmlspecialchars($m['especialidad_nombre']) ?></span>
                        <?php else: ?>
                            <span class="texto-suave">General</span>
                        <?php endif; ?>
                    </td>
                    <td class="acciones">
                        <?php if (in_array('gestionar_materias', $_SESSION['permisos'] ?? [])): ?>
                        <a href="/materias/editar?id=<?= $m['id'] ?>" class="gapi-btn-mini">Editar</a>
                        <form method="POST" action="/materias/eliminar" style="display:inline"
                              onsubmit="return confirm('¿Eliminar esta materia?')">
                            <input type="hidden" name="id" value="<?= $m['id'] ?>">
                            <button type="submit" class="gapi-btn-mini btn-peligro">Eliminar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($materias)): ?>
                <tr><td colspan="5" class="celda-vacia">No hay materias cargadas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
