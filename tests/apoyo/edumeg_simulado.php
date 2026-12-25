<?php
// EduMeg simulado para portal_alumno_test.php: respeta el contrato de sitio_api.php?action=login.
if (PHP_SAPI !== 'cli-server' || !getenv('EDUMEG_SIM_DIR')) { http_response_code(404); exit; }
header('Content-Type: application/json');
$responder = function (int $estado, array $datos): never { http_response_code($estado); exit(json_encode($datos)); };
file_put_contents(getenv('EDUMEG_SIM_DIR') . '/pedidos', json_encode([$_GET, $_POST]) . "\n", FILE_APPEND);

if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) !== '/sitio_api.php' || ($_GET['sitio'] ?? '') !== 'gapi'
    || ($_SERVER['HTTP_X_EDUMEG_SITE_KEY'] ?? '') !== getenv('EDUMEG_SIM_CLAVE')) $responder(403, ['ok' => false, 'error' => 'Conexión no autorizada.']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ($_GET['action'] ?? '') !== 'login') $responder(400, ['ok' => false, 'error' => 'Acción no válida.']);
if (empty($_POST['ip'])) $responder(400, ['ok' => false, 'error' => 'Falta la IP.']);
$cuentas = json_decode((string)file_get_contents(getenv('EDUMEG_SIM_DIR') . '/cuentas'), true);
$c = $cuentas[strtolower(trim($_POST['email'] ?? ''))] ?? null;
if (isset($c['estado'])) $responder($c['estado'], ['ok' => false, 'error' => $c['error']]);
if (!$c || $c['clave'] !== ($_POST['password'] ?? '')) $responder(401, ['ok' => false, 'error' => 'Correo o contraseña incorrectos.']);
$responder(200, ['ok' => true, 'student' => ['id' => $c['id'], 'email' => strtolower(trim($_POST['email'])), 'name' => $c['nombre'], 'courseId' => null, 'courseName' => null]]);
