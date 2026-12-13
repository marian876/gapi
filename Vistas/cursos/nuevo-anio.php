<?php
$titulo = 'Nuevo año académico';
$mainAttr = 'style="max-width:420px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>
    <div class="pagina-header">
        <h2>Nuevo año académico</h2>
        <a href="/cursos" class="gapi-btn-secundario">Volver</a>
    </div>
    <div class="card">
        <form method="POST" action="/cursos/anio/crear">
            <div class="campo">
                <label>Año <span style="color:var(--peligro)">*</span></label>
                <input type="number" name="anio" min="2020" max="2099"
                       value="<?= date('Y') + 1 ?>" required autofocus>
            </div>
            <div style="display:flex;gap:.75rem;margin-top:1rem">
                <a href="/cursos" class="gapi-btn-secundario">Cancelar</a>
                <button type="submit" class="gapi-btn-primario">Crear año</button>
            </div>
        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
