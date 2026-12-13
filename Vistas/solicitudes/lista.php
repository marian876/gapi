<?php
$titulo = 'Solicitudes de acceso';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Solicitudes de acceso</h2>
    </div>

    <?php
    $pendientes = array_filter($solicitudes, fn($s) => $s['estado'] === 'pendiente');
    $revisadas  = array_filter($solicitudes, fn($s) => $s['estado'] !== 'pendiente');
    ?>

    <?php if (!empty($pendientes)): ?>
    <h3 style="margin-bottom:.75rem">Pendientes de revisión</h3>
    <div class="tabla-contenedor" style="margin-bottom:2rem">
        <table class="tabla">
            <thead>
                <tr><th>Nombre</th><th>Email</th><th>Rol solicitado</th><th>Fecha</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pendientes as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['apellido'] . ', ' . $s['nombre']) ?></td>
                <td><?= htmlspecialchars($s['email']) ?></td>
                <td><span class="badge"><?= htmlspecialchars($s['rol_nombre']) ?></span></td>
                <td><?= date('d/m/Y H:i', strtotime($s['fecha_solicitud'])) ?></td>
                <td>
                    <form method="POST" action="/solicitudes/aprobar" style="display:inline">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button type="submit" class="gapi-btn-mini badge-verde" style="border-color:#86efac">Aprobar</button>
                    </form>
                    <button type="button" class="gapi-btn-mini btn-peligro"
                            onclick="abrirRechazo(<?= $s['id'] ?>, '<?= htmlspecialchars($s['nombre'] . ' ' . $s['apellido'], ENT_QUOTES) ?>')">
                        Rechazar
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($revisadas)): ?>
    <h3 style="margin-bottom:.75rem;color:var(--texto-suave)">Historial</h3>
    <div class="tabla-contenedor">
        <table class="tabla">
            <thead>
                <tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th>Revisado por</th><th>Fecha revisión</th></tr>
            </thead>
            <tbody>
            <?php foreach ($revisadas as $s): ?>
            <tr>
                <td><?= htmlspecialchars($s['apellido'] . ', ' . $s['nombre']) ?></td>
                <td><?= htmlspecialchars($s['email']) ?></td>
                <td><span class="badge"><?= htmlspecialchars($s['rol_nombre']) ?></span></td>
                <td>
                    <?php if ($s['estado'] === 'aprobada'): ?>
                        <span class="badge badge-verde">Aprobada</span>
                    <?php else: ?>
                        <span class="badge badge-gris" title="<?= htmlspecialchars($s['motivo_rechazo'] ?? '') ?>">Rechazada</span>
                    <?php endif; ?>
                </td>
                <td><?= $s['revisor_nombre'] ? htmlspecialchars($s['revisor_apellido'] . ', ' . $s['revisor_nombre']) : '—' ?></td>
                <td><?= $s['fecha_revision'] ? date('d/m/Y H:i', strtotime($s['fecha_revision'])) : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if (empty($solicitudes)): ?>
    <p class="texto-suave" style="margin-top:2rem">No hay solicitudes de acceso todavía.</p>
    <?php endif; ?>
</main>

<!-- Modal de rechazo -->
<div id="modal-rechazo" class="modal-fondo" style="display:none">
    <div class="modal-caja">
        <h3>Rechazar solicitud</h3>
        <p id="modal-nombre" style="color:var(--texto-suave);margin:.5rem 0 1rem"></p>
        <form method="POST" action="/solicitudes/rechazar">
            <input type="hidden" name="id" id="modal-id">
            <div class="campo">
                <label>Motivo del rechazo (opcional)</label>
                <textarea name="motivo" rows="3" style="width:100%;border:1px solid var(--borde);border-radius:var(--radio);padding:.6rem;font-family:inherit"></textarea>
            </div>
            <div style="display:flex;gap:.75rem;justify-content:flex-end">
                <button type="button" class="gapi-btn-secundario" onclick="cerrarModal()">Cancelar</button>
                <button type="submit" class="gapi-btn-primario" style="background:var(--peligro)">Rechazar</button>
            </div>
        </form>
    </div>
</div>

<script>
function abrirRechazo(id, nombre) {
    document.getElementById('modal-id').value = id;
    document.getElementById('modal-nombre').textContent = nombre;
    document.getElementById('modal-rechazo').style.display = 'flex';
}
function cerrarModal() {
    document.getElementById('modal-rechazo').style.display = 'none';
}
document.getElementById('modal-rechazo').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});
</script>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
