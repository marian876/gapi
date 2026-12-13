<?php
$titulo = 'Datos del colegio';
$mainAttr = 'style="max-width:640px"';
require __DIR__ . '/../layouts/cabecera.php';
?>
<?php require __DIR__ . '/../layouts/flash.php'; ?>

    <div class="pagina-header">
        <h2>Datos del colegio</h2>
    </div>

    <div class="card">
        <form method="POST" action="/colegio/datos" enctype="multipart/form-data">

            <div class="campo">
                <label>Nombre del colegio</label>
                <input type="text" name="nombre"
                       value="<?= htmlspecialchars($config['colegio_nombre'] ?? '') ?>"
                       placeholder="Ej: Colegio Nacional San José">
            </div>

            <div class="campo">
                <label>Dirección</label>
                <input type="text" name="direccion"
                       value="<?= htmlspecialchars($config['colegio_direccion'] ?? '') ?>"
                       placeholder="Ej: Av. Mariscal López 1234, Asunción">
            </div>

            <div class="campo">
                <label>Dominio(s) de correo institucional</label>
                <input type="text" name="dominios"
                       value="<?= htmlspecialchars($config['colegio_dominios'] ?? '') ?>"
                       placeholder="Ej: colegio.edu.py, escuela.edu.py">
                <small style="color:var(--texto-3);font-size:.78rem">Separados por coma si hay más de uno. Se usan para validar correos al registrar usuarios.</small>
            </div>

            <div class="campo">
                <label>Sitio web principal</label>
                <input type="url" name="web"
                       value="<?= htmlspecialchars($config['colegio_web'] ?? '') ?>"
                       placeholder="https://www.colegio.edu.py">
            </div>

            <p style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--texto-3);margin:.75rem 0 .25rem">Redes sociales</p>

            <div class="campo">
                <label>Facebook</label>
                <input type="url" name="facebook"
                       value="<?= htmlspecialchars($config['colegio_facebook'] ?? '') ?>"
                       placeholder="https://facebook.com/nombre-del-colegio">
            </div>

            <div class="campo">
                <label>Instagram</label>
                <input type="url" name="instagram"
                       value="<?= htmlspecialchars($config['colegio_instagram'] ?? '') ?>"
                       placeholder="https://instagram.com/nombre-del-colegio">
            </div>

            <div class="campo">
                <label>Otras redes sociales</label>
                <textarea name="otras_redes" rows="3"
                          placeholder="Una por línea. Ej:&#10;https://tiktok.com/@colegio&#10;https://youtube.com/@colegio"
                          style="resize:vertical"><?= htmlspecialchars($config['colegio_otras_redes'] ?? '') ?></textarea>
            </div>

            <p style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--texto-3);margin:.75rem 0 .25rem">Otros sitios importantes</p>

            <div class="campo">
                <label>Otros sitios web</label>
                <textarea name="otros_sitios" rows="3"
                          placeholder="Una por línea. Ej:&#10;https://plataforma.colegio.edu.py&#10;https://biblioteca.colegio.edu.py"
                          style="resize:vertical"><?= htmlspecialchars($config['colegio_otros_sitios'] ?? '') ?></textarea>
                <small style="color:var(--texto-3);font-size:.78rem">Plataformas, portales, intranet u otros links relevantes del colegio.</small>
            </div>

            <div class="campo">
                <label>Logo del colegio</label>
                <?php if (!empty($config['colegio_logo'])): ?>
                <div style="margin-bottom:.75rem">
                    <img src="<?= htmlspecialchars($config['colegio_logo']) ?>?v=<?= time() ?>"
                         alt="Logo actual" style="max-height:80px;border-radius:var(--radio);border:1px solid var(--borde);padding:.4rem;background:#fff">
                    <p style="font-size:.78rem;color:var(--texto-3);margin-top:.3rem">Logo actual — subí uno nuevo para reemplazarlo</p>
                </div>
                <?php endif; ?>
                <input type="file" name="logo" accept=".jpg,.jpeg,.png,.svg,.webp"
                       style="font-size:.875rem">
                <small style="color:var(--texto-3);font-size:.78rem">Formatos: JPG, PNG, SVG, WebP. Recomendado: fondo transparente (PNG o SVG).</small>
            </div>

            <div style="display:flex;justify-content:flex-end;margin-top:1.25rem">
                <button type="submit" class="gapi-btn-primario">Guardar datos</button>
            </div>

        </form>
    </div>
</main>
</div>
<?php require __DIR__ . '/../layouts/pie.php'; ?>
