<?php
$titulo = 'Bachilleratos';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Bachilleratos</h2>
        <a href="/bachilleratos/crear" class="gapi-btn-primario">+ Nuevo bachillerato</a>
    </div>

    <div class="card">
        <p style="color:var(--texto-2);font-size:.875rem;margin-bottom:1.25rem">
            Los bachilleratos aplican a los cursos de <strong>Educación Media</strong>.
            Las materias asociadas a un bachillerato solo aparecen en secciones de esa orientación.
        </p>
        <div class="tabla-contenedor">
            <table class="tabla">
                <thead>
                    <tr><th>Nombre</th><th>Descripción</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($bachilleratos as $b): ?>
                <?php $enUso = (int) $b['en_uso'] > 0; ?>
                <tr>
                    <td><strong><?= htmlspecialchars($b['nombre']) ?></strong></td>
                    <td style="color:var(--texto-2)"><?= htmlspecialchars($b['descripcion'] ?? '—') ?></td>
                    <td>
                        <span class="badge <?= $b['activo'] ? 'badge-exito' : 'badge-inactivo' ?>">
                            <?= $b['activo'] ? 'Activo' : 'Inactivo' ?>
                        </span>
                    </td>
                    <td style="white-space:nowrap;display:flex;gap:.4rem;align-items:center">
                        <a href="/bachilleratos/editar?id=<?= $b['id'] ?>" class="gapi-btn-mini">Editar</a>

                        <?php if ($enUso): ?>
                        <form method="POST" action="/bachilleratos/toggle-activo">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <button type="submit" class="gapi-btn-mini <?= $b['activo'] ? 'btn-peligro' : '' ?>">
                                <?= $b['activo'] ? 'Desactivar' : 'Activar' ?>
                            </button>
                        </form>
                        <?php else: ?>
                        <form method="POST" action="/bachilleratos/eliminar"
                              onsubmit="return confirm('¿Eliminar el bachillerato &laquo;<?= htmlspecialchars($b['nombre'], ENT_QUOTES) ?>&raquo;? Esta acción no se puede deshacer.')">
                            <input type="hidden" name="id" value="<?= $b['id'] ?>">
                            <button type="submit" class="gapi-btn-mini btn-peligro">Eliminar</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($bachilleratos)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--texto-3)">No hay bachilleratos cargados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
