<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis puntajes — GAPI</title>
    <link rel="stylesheet" href="/css/gapi.css">
</head>
<body class="pagina-publica">
<main class="login-contenedor">
    <div class="login-caja">
        <h1 class="login-titulo">GAPI</h1>
        <p class="login-subtitulo">Mis puntajes</p>
        <p style="text-align:center;margin-bottom:1.5rem"><?= htmlspecialchars($mensaje) ?></p>
        <?php if ($puedeIngresar): ?>
        <a href="/alumno/ingresar" class="gapi-btn-primario btn-bloque">Ingresar con EduMeg</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
