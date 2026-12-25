<?php
$titulo = 'Datos del sistema';
$css = <<<'CSS'
.img-preview { display:flex; align-items:center; gap:1rem; margin-bottom:.5rem; }
.img-preview img { border:1px solid var(--borde); border-radius:var(--radio); padding:.35rem; background:#fff; }
.img-label { font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--texto-3); margin:.75rem 0 .25rem; }
CSS;
$mainAttr = 'style="max-width:640px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Datos del sistema</h2>
    </div>

    <div class="card">
        <form method="POST" action="/sistema/datos" enctype="multipart/form-data">

            <div class="campo">
                <label>Nombre de la aplicación</label>
                <input type="text" name="nombre"
                       value="<?= htmlspecialchars($config['sistema_nombre'] ?? '') ?>"
                       placeholder="Ej: GAPI — Gestión Pedagógica">
            </div>

            <div class="campo">
                <label>Descripción</label>
                <textarea name="descripcion" rows="3" style="resize:vertical"
                          placeholder="Breve descripción del sistema que aparece en pantallas de bienvenida o reportes."><?= htmlspecialchars($config['sistema_descripcion'] ?? '') ?></textarea>
            </div>

            <p class="img-label">Ingreso de alumnos</p>
            <div class="campo">
                <label for="alumnos_edumeg_url">Dirección del sitio EduMeg</label>
                <input type="url" id="alumnos_edumeg_url" name="alumnos_edumeg_url"
                       value="<?= htmlspecialchars($config['alumnos_edumeg_url'] ?? '') ?>"
                       placeholder="https://…/public">
            </div>
            <div class="campo">
                <label for="alumnos_edumeg_clave">Clave para el ingreso de alumnos</label>
                <input type="password" id="alumnos_edumeg_clave" name="alumnos_edumeg_clave" autocomplete="off"
                       placeholder="<?= !empty($config['alumnos_edumeg_clave']) ? 'Guardada — escribí otra para reemplazarla' : 'Pegá la clave' ?>">
                <small style="color:var(--texto-3);font-size:.78rem">Con esto, los alumnos entran con su cuenta de EduMeg y ven solo sus puntajes, sin las notas. Si borrás la dirección, el ingreso de alumnos se apaga.</small>
            </div>

            <p class="img-label">Conexión con EduMeg</p>
            <div class="campo">
                <label for="edumeg_url">Dirección de EduMeg</label>
                <input type="url" id="edumeg_url" name="edumeg_url"
                       value="<?= htmlspecialchars($config['edumeg_url'] ?? '') ?>"
                       placeholder="https://…/api/gapi.php">
            </div>
            <div class="campo">
                <label for="edumeg_clave">Clave de EduMeg</label>
                <input type="password" id="edumeg_clave" name="edumeg_clave" autocomplete="off"
                       placeholder="<?= !empty($config['edumeg_clave']) ? 'Guardada — escribí otra para reemplazarla' : 'Pegá la clave' ?>">
                <small style="color:var(--texto-3);font-size:.78rem">En EduMeg, como administradora: menú del perfil → 🔗 GAPI → 🔑. Con esto, las tareas vinculadas traen sus notas de EduMeg al abrir la planilla. Si borrás la dirección, se desconecta.</small>
            </div>

            <p class="img-label">Imágenes del sistema</p>

            <!-- Logo -->
            <div class="campo">
                <label>Logo</label>
                <?php if (!empty($config['sistema_logo'])): ?>
                <div class="img-preview">
                    <img src="<?= htmlspecialchars($config['sistema_logo']) ?>?v=<?= time() ?>"
                         alt="Logo" style="max-height:60px;max-width:180px">
                    <span style="font-size:.78rem;color:var(--texto-3)">Logo actual</span>
                </div>
                <?php endif; ?>
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.svg,.webp" style="font-size:.875rem">
                <small style="color:var(--texto-3);font-size:.78rem">Usado en la barra lateral y cabeceras. Recomendado: PNG o SVG con fondo transparente.</small>
            </div>

            <!-- Ícono -->
            <div class="campo">
                <label>Ícono (favicon)</label>
                <?php if (!empty($config['sistema_icono'])): ?>
                <div class="img-preview">
                    <img src="<?= htmlspecialchars($config['sistema_icono']) ?>?v=<?= time() ?>"
                         alt="Ícono" style="max-height:32px;max-width:32px">
                    <span style="font-size:.78rem;color:var(--texto-3)">Ícono actual</span>
                </div>
                <?php endif; ?>
                <input type="file" name="icono" accept=".png,.svg,.ico,.webp" style="font-size:.875rem">
                <small style="color:var(--texto-3);font-size:.78rem">Se muestra en la pestaña del navegador. Recomendado: PNG cuadrado 64×64 px o ICO.</small>
            </div>

            <!-- Afiche -->
            <div class="campo">
                <label>Afiche</label>
                <?php if (!empty($config['sistema_afiche'])): ?>
                <div class="img-preview">
                    <img src="<?= htmlspecialchars($config['sistema_afiche']) ?>?v=<?= time() ?>"
                         alt="Afiche" style="max-height:100px;max-width:200px">
                    <span style="font-size:.78rem;color:var(--texto-3)">Afiche actual</span>
                </div>
                <?php endif; ?>
                <input type="file" name="afiche" accept=".jpg,.jpeg,.png,.svg,.webp" style="font-size:.875rem">
                <small style="color:var(--texto-3);font-size:.78rem">Imagen promocional del sistema, usada en pantalla de inicio de sesión o portadas de reportes.</small>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:1.25rem">
                <button type="submit" class="gapi-btn-primario">Guardar datos</button>
            </div>

        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
