<?php
$titulo = 'Ingreso de alumnos';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Ingreso de alumnos</h2>
    </div>
    <p style="margin-bottom:1.25rem;color:var(--texto-2);max-width:65ch">
        Alumnos que ya entraron a ver sus puntajes. Cada correo queda vinculado a la primera cuenta de EduMeg que entró con él.
        Si la cuenta no es del alumno, corregila primero en EduMeg y después desvinculala acá.
    </p>

    <?php if (!$accesos): ?>
    <p>Todavía no entró ningún alumno.</p>
    <?php else: ?>
    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr><th>Nombre en EduMeg</th><th>Nombre en GAPI</th><th>Correo</th><th>Primer ingreso</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($accesos as $a): ?>
            <tr>
                <td><?= htmlspecialchars($a['nombre_edumeg']) ?></td>
                <td><?= htmlspecialchars($a['nombre_gapi'] ?? '—') ?></td>
                <td><?= htmlspecialchars($a['correo']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($a['primer_ingreso'])) ?></td>
                <td>
                    <form method="POST" action="/alumnos/accesos/desvincular">
                        <input type="hidden" name="correo" value="<?= htmlspecialchars($a['correo']) ?>">
                        <button type="submit" class="gapi-btn-mini btn-peligro">Desvincular</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
