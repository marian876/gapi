<?php
$titulo = 'Ingreso de alumnos';
require __DIR__ . '/../layouts/cabecera.php';
$pendientes  = array_filter($accesos, fn($a) => !$a['habilitado']);
$habilitados = array_filter($accesos, fn($a) => $a['habilitado']);
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Ingreso de alumnos</h2>
    </div>
    <p style="margin-bottom:1.25rem;color:var(--texto-2);max-width:65ch">
        La primera vez que un alumno entra con EduMeg, sus puntajes quedan ocultos hasta que lo habilites acá.
        Confirmá que la cuenta sea del alumno, sobre todo si los nombres no coinciden.
    </p>

    <?php if (!$accesos): ?>
    <p>Todavía no entró ningún alumno.</p>
    <?php endif; ?>

    <?php foreach (['Pendientes' => $pendientes, 'Habilitados' => $habilitados] as $tituloLista => $lista): if (!$lista) continue; ?>
    <h3 style="margin-bottom:.75rem"><?= $tituloLista ?> (<?= count($lista) ?>)</h3>
    <div class="tabla-contenedor" style="margin-bottom:2rem">
        <table class="tabla">
            <thead>
                <tr><th>Nombre en EduMeg</th><th>Nombre en GAPI</th><th>Correo</th><th>Primer ingreso</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($lista as $a): ?>
            <tr>
                <td><?= htmlspecialchars($a['nombre_edumeg']) ?></td>
                <td><?= htmlspecialchars($a['nombre_gapi'] ?? '—') ?></td>
                <td><?= htmlspecialchars($a['correo']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($a['primer_ingreso'])) ?></td>
                <td style="white-space:nowrap">
                    <?php if (!$a['habilitado']): ?>
                    <form method="POST" action="/alumnos/accesos/habilitar" style="display:inline">
                        <input type="hidden" name="cuentas[]" value="<?= (int)$a['edumeg_id'] ?>|<?= htmlspecialchars($a['correo']) ?>">
                        <button type="submit" class="gapi-btn-mini badge-verde" style="border-color:#86efac">Habilitar</button>
                    </form>
                    <?php endif; ?>
                    <form method="POST" action="/alumnos/accesos/quitar" style="display:inline">
                        <input type="hidden" name="correo" value="<?= htmlspecialchars($a['correo']) ?>">
                        <button type="submit" class="gapi-btn-mini btn-peligro">Quitar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($lista === $pendientes && count($pendientes) > 1): ?>
    <form method="POST" action="/alumnos/accesos/habilitar" style="margin:-1rem 0 2rem"
          onsubmit="return confirm('¿Habilitar a los <?= count($pendientes) ?> alumnos de la lista?')">
        <?php foreach ($pendientes as $a): ?>
        <input type="hidden" name="cuentas[]" value="<?= (int)$a['edumeg_id'] ?>|<?= htmlspecialchars($a['correo']) ?>">
        <?php endforeach; ?>
        <button type="submit" class="gapi-btn-primario">Habilitar a todos</button>
    </form>
    <?php endif; ?>
    <?php endforeach; ?>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
