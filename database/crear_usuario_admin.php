<?php
/**
 * Script de uso único para crear el usuario administrador.
 * Ejecutar UNA sola vez desde la línea de comandos:
 *
 *   cd /ruta/al/proyecto
 *   php database/crear_usuario_admin.php
 *
 * Luego borrar o mover este archivo fuera del directorio público.
 * NUNCA subir este archivo al servidor sin protección.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';

// ── Completar estos datos antes de ejecutar ──
$nombre      = 'María Eugenia González';
$email       = 'marian876@gmail.com';
$contrasena  = '';   // <-- completar con la contraseña real antes de ejecutar
// ─────────────────────────────────────────────

if ($contrasena === '') {
    die("Error: completá el campo \$contrasena en este script antes de ejecutarlo.\n");
}

$hash = password_hash($contrasena, PASSWORD_BCRYPT, ['cost' => 12]);

$db   = Database::conexion();
$stmt = $db->prepare(
    'INSERT INTO profesores (nombre, email, password_hash, rol_sistema, activo)
     VALUES (?, ?, ?, ?, 1)
     ON DUPLICATE KEY UPDATE
       nombre        = VALUES(nombre),
       password_hash = VALUES(password_hash),
       rol_sistema   = VALUES(rol_sistema)'
);
$stmt->execute([$nombre, $email, $hash, 'admin']);

echo "Usuario creado/actualizado correctamente.\n";
echo "Email: $email\n";
echo "Acordate de eliminar este archivo o sacarlo del directorio público.\n";
