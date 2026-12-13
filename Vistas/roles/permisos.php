<?php
$titulo = 'Permisos de ' . (htmlspecialchars($rol['nombre']));
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Permisos: <?= htmlspecialchars($rol['nombre']) ?></h2>
        <a href="/roles" class="gapi-btn-secundario">Volver a roles</a>
    </div>
    <div class="card" style="max-width:600px">
        <form method="POST" action="/roles/permisos">
            <input type="hidden" name="rol_id" value="<?= $rol['id'] ?>">
            <?php
            $modulo_actual = '';
            foreach ($permisos as $p):
                if ($p['modulo'] !== $modulo_actual):
                    if ($modulo_actual !== '') echo '</div>';
                    $modulo_actual = $p['modulo'];
            ?>
            <h3 class="permisos-seccion"><?= ucfirst(htmlspecialchars($p['modulo'])) ?></h3>
            <div class="permisos-grupo">
            <?php endif; ?>
                <label class="permiso-item">
                    <input type="checkbox" name="permisos[]" value="<?= $p['id'] ?>" <?= $p['tiene'] ? 'checked' : '' ?>>
                    <span>
                        <strong><?= htmlspecialchars($p['descripcion']) ?></strong>
                        <code><?= htmlspecialchars($p['clave']) ?></code>
                    </span>
                </label>
            <?php endforeach; ?>
            <?php if ($modulo_actual !== '') echo '</div>'; ?>

            <button type="submit" class="gapi-btn-primario" style="margin-top:1.5rem">Guardar permisos</button>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
