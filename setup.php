<?php
/**
 * Instalación inicial — crea el primer usuario administrador.
 * Se desactiva automáticamente cuando ya existe un usuario.
 * Eliminar este archivo del servidor después de usarlo.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$error = '';
$exito = false;

try {
    $db    = Database::conexion();
    $total = (int) $db->query('SELECT COUNT(*) FROM profesores')->fetchColumn();
    if ($total > 0) {
        die('<p style="font-family:sans-serif;padding:2rem">Ya existe un usuario registrado. Esta página está desactivada. <a href="/">Ir al login</a></p>');
    }
} catch (Exception $e) {
    $error = 'No se puede conectar a la base de datos. Verificá el archivo .env y que las tablas estén creadas.<br><small>' . htmlspecialchars($e->getMessage()) . '</small>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $nombre    = trim($_POST['nombre']    ?? '');
    $apellido  = trim($_POST['apellido'] ?? '');
    $email     = trim($_POST['email']    ?? '');
    $pass      = $_POST['contrasena']    ?? '';
    $confirma  = $_POST['confirmar']     ?? '';

    if (!$nombre || !$apellido || !$email || !$pass) {
        $error = 'Completá todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El email no tiene formato válido.';
    } elseif (strlen($pass) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($pass !== $confirma) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        // Obtener rol administrador
        $rolId = $db->query("SELECT id FROM roles WHERE LOWER(nombre) = 'administrador' LIMIT 1")->fetchColumn();
        if (!$rolId) {
            $error = 'No se encontró el rol Administrador. Asegurate de haber ejecutado el esquema SQL completo.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT, ['cost' => 12]);
            $stmt = $db->prepare('INSERT INTO profesores (nombre, apellido, email, password_hash, rol_id, activo) VALUES (?,?,?,?,?,1)');
            $stmt->execute([$nombre, $apellido, $email, $hash, $rolId]);
            $exito = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Instalación — GAPI</title>
    <link rel="stylesheet" href="/css/gapi.css">
</head>
<body class="pagina-login">
<main class="login-contenedor">
    <div class="login-caja">
        <h1 class="login-titulo">GAPI</h1>
        <p class="login-subtitulo">Instalación inicial</p>

        <?php if ($exito): ?>
            <div class="alerta alerta-exito">
                <strong>Usuario administrador creado.</strong><br>
                <a href="/">Ir al login</a> — y después eliminá <code>setup.php</code> del servidor.
            </div>
        <?php else: ?>
            <div class="alerta" style="background:#fef9c3;border-color:#fde047;color:#713f12;margin-bottom:1rem;font-size:.85rem">
                Esta página solo funciona la primera vez. Eliminala del servidor después de crear el usuario.
            </div>
            <?php if ($error): ?>
            <div class="alerta alerta-error"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="campos-dobles">
                    <div class="campo">
                        <label>Nombre</label>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" required>
                    </div>
                    <div class="campo">
                        <label>Apellido</label>
                        <input type="text" name="apellido" value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="campo">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="campo">
                    <label>Contraseña (mínimo 8 caracteres)</label>
                    <input type="password" name="contrasena" required minlength="8">
                </div>
                <div class="campo">
                    <label>Repetir contraseña</label>
                    <input type="password" name="confirmar" required>
                </div>
                <button type="submit" class="gapi-btn-primario btn-bloque">Crear administrador</button>
            </form>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
