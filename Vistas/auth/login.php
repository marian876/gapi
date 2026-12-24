<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — GAPI</title>
    <link rel="stylesheet" href="/css/gapi.css">
</head>
<body class="pagina-publica">
<main class="login-contenedor">
    <div class="login-caja">
        <h1 class="login-titulo">GAPI</h1>
        <p class="login-subtitulo">Gestión y Acompañamiento Pedagógico Integral</p>

        <?php if (!empty($flash)): ?>
        <div class="alerta alerta-<?= htmlspecialchars($flash['tipo']) ?>">
            <?= htmlspecialchars($flash['mensaje']) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="/login" novalidate>
            <div class="campo">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email" autofocus>
            </div>
            <div class="campo">
                <label for="contrasena">Contraseña</label>
                <input type="password" id="contrasena" name="contrasena" required autocomplete="current-password">
            </div>
            <button type="submit" class="gapi-btn-primario btn-bloque">Ingresar</button>
        </form>

        <p style="text-align:center;margin-top:1.25rem;font-size:.875rem">
            ¿No tenés cuenta? <a href="/registro">Solicitar acceso</a>
        </p>
        <?php if (!empty($ingresoAlumnos)): ?>
        <p style="text-align:center;margin-top:.5rem;font-size:.875rem">
            ¿Sos alumno? <a href="/alumno/ingresar">Ver mis puntajes</a>
        </p>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
