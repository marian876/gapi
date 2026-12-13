<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Solicitar acceso — GAPI</title>
    <link rel="stylesheet" href="/css/gapi.css">
</head>
<body class="pagina-publica">
<main class="login-contenedor">
    <div class="login-caja" style="max-width:440px">
        <h1 class="login-titulo">GAPI</h1>
        <p class="login-subtitulo">Solicitar acceso al sistema</p>

        <?php if (!empty($flash)): ?>
        <div class="alerta alerta-<?= htmlspecialchars($flash['tipo']) ?>">
            <?= htmlspecialchars($flash['mensaje']) ?>
        </div>
        <?php endif; ?>

        <div class="alerta" style="background:#eff6ff;border-color:#bfdbfe;color:#1e40af;font-size:.85rem">
            Tu solicitud será revisada por un superior. Recibirás acceso una vez aprobada.
        </div>

        <form method="POST" action="/registro" novalidate>
            <div class="campos-dobles">
                <div class="campo">
                    <label>Nombre</label>
                    <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required autofocus>
                </div>
                <div class="campo">
                    <label>Apellido</label>
                    <input type="text" name="apellido" value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>" required>
                </div>
            </div>
            <div class="campo">
                <label>Email institucional</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
            </div>
            <div class="campo">
                <label>Rol que solicitás</label>
                <select name="rol_id" required>
                    <option value="">— Seleccioná —</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= $r['id'] ?>" <?= ($_POST['rol_id'] ?? 0) == $r['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($r['nombre']) ?>
                        <?php if ($r['descripcion']): ?>— <?= htmlspecialchars($r['descripcion']) ?><?php endif; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="campo">
                <label>Contraseña (mínimo 8 caracteres)</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </div>
            <div class="campo">
                <label>Repetir contraseña</label>
                <input type="password" name="confirmar" required autocomplete="new-password">
            </div>
            <button type="submit" class="gapi-btn-primario btn-bloque">Enviar solicitud</button>
        </form>

        <p style="text-align:center;margin-top:1rem;font-size:.875rem">
            ¿Ya tenés cuenta? <a href="/login">Iniciar sesión</a>
        </p>
    </div>
</main>
</body>
</html>
