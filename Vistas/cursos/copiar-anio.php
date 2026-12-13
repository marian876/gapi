<?php
$titulo = 'Copiar configuración';
$mainAttr = 'style="max-width:480px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Copiar configuración de otro año</h2>
        <a href="/cursos?anio_id=<?= $anioId ?>" class="gapi-btn-secundario">Volver</a>
    </div>
    <div class="card">
        <p style="color:var(--texto-2);font-size:.875rem;margin-bottom:1.25rem">
            Copiá las secciones (y opcionalmente las asignaciones de docentes) de un año a otro.
        </p>
        <form method="POST" action="/cursos/anio/copiar">
            <div class="campo">
                <label>Año origen (copiar <em>de</em>) <span style="color:var(--peligro)">*</span></label>
                <select name="origen_id" required>
                    <?php foreach ($anios as $a): ?>
                    <?php if ($a['id'] == $anioId) continue; ?>
                    <option value="<?= $a['id'] ?>"><?= $a['anio'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label>Año destino (copiar <em>a</em>) <span style="color:var(--peligro)">*</span></label>
                <select name="destino_id" required>
                    <?php foreach ($anios as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= $a['id'] == $anioId ? 'selected' : '' ?>>
                        <?= $a['anio'] ?><?= $a['activo'] ? ' (activo)' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-weight:normal">
                    <input type="checkbox" name="con_asignaciones" value="1" checked>
                    <span>Copiar también asignaciones de docentes</span>
                </label>
            </div>
            <div style="display:flex;gap:.75rem;margin-top:1rem">
                <a href="/cursos?anio_id=<?= $anioId ?>" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">Copiar configuración</button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
