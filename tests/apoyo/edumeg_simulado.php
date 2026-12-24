<?php
// EduMeg simulado para portal_alumno_test.php: respeta el contrato de sitio_acceso.php y sitio_api.php.
if (PHP_SAPI !== 'cli-server' || !getenv('EDUMEG_SIM_DIR')) { http_response_code(404); exit; }
$dir   = getenv('EDUMEG_SIM_DIR');
$ruta  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($ruta === '/sitio_acceso.php') {
    $code = bin2hex(random_bytes(32));
    file_put_contents("$dir/$code", json_encode(['state' => $_GET['state'], 'student' => json_decode(file_get_contents("$dir/cuenta"), true)]));
    header('Location: ' . getenv('EDUMEG_SIM_VUELTA') . '?state=' . $_GET['state'] . '&code=' . $code);
    exit;
}
header('Content-Type: application/json');
$archivo = $dir . '/' . basename((string)($_POST['code'] ?? 'x'));
$pase    = is_file($archivo) ? json_decode(file_get_contents($archivo), true) : null;
if (($_GET['sitio'] ?? '') !== 'gapi' || ($_GET['action'] ?? '') !== 'redeem'
    || ($_SERVER['HTTP_X_EDUMEG_SITE_KEY'] ?? '') !== getenv('EDUMEG_SIM_CLAVE')
    || !$pase || $pase['state'] !== ($_POST['state'] ?? '')) {
    http_response_code(401);
    exit(json_encode(['ok' => false, 'error' => 'El acceso venció o ya fue utilizado.']));
}
unlink($archivo);
echo json_encode(['ok' => true, 'student' => $pase['student']]);
