<?php
$titulo = 'Especialidades';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Especialidades (Educación Media)</h2>
        <a href="/especialidades/crear" class="gapi-btn-primario">+ Nueva especialidad</a>
    </div>

    <div class="card">
        <p style="color:var(--texto-2);font-size:.875rem;margin-bottom:1rem">
            Las especialidades aplican solo a los cursos de Educación Media.
            Las materias marcadas con una especialidad solo aparecen disponibles en secciones de esa especialidad.
        </p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Nombre</th><th>Descripción</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($especialidades as $e): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($e['nombre']) ?></strong></td>
                    <td style="color:var(--texto-2)"><?= htmlspecialchars($e['descripcion'] ?? '—') ?></td>
                    <td>
                        <span class="badge <?= $e['activo'] ? 'badge-exito' : 'badge-inactivo' ?>">
                            <?= $e['activo'] ? 'Activa' : 'Inactiva' ?>
                        </span>
                    </td>
                    <td style="white-space:nowrap">
                        <a href="/especialidades/editar?id=<?= $e['id'] ?>" class="gapi-btn-mini">Editar</a>
                        <form method="POST" action="/especialidades/toggle-activo" style="display:inline">
                            <input type="hidden" name="id"     value="<?= $e['id'] ?>">
                            <input type="hidden" name="activo" value="<?= $e['activo'] ?>">
                            <button type="submit" class="gapi-btn-mini <?= $e['activo'] ? 'btn-peligro' : '' ?>">
                                <?= $e['activo'] ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($especialidades)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--texto-3)">No hay especialidades cargadas.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
