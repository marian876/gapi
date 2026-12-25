<?php
declare(strict_types=1);
/**
 * Vista de alumnos de punta a punta, con un EduMeg simulado y una base de PRUEBA que el test vacía.
 *   GAPI_TEST_DB=gapi_prueba GAPI_TEST_USER=gapi GAPI_TEST_PASS=gapi php tests/portal_alumno_test.php
 * La base necesita el esquema de database/, incluido alumnos_acceso.sql. Sin GAPI_TEST_DB no corre.
 * Con GAPI_TEST_DEJAR=1 deja los datos inventados cargados y los servidores abiertos.
 */
$base = getenv('GAPI_TEST_DB');
if (!$base) { echo "— Sin GAPI_TEST_DB: se omite (necesita una base de prueba).\n"; exit(0); }
if (!preg_match('/prueba|test/i', $base)) { fwrite(STDERR, "La base debe llamarse …prueba o …test.\n"); exit(1); }

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) throw new RuntimeException("✗ $mensaje");
    echo "✓ {$mensaje}\n";
}

$raiz   = dirname(__DIR__);
$puerto = (int)(getenv('GAPI_TEST_WEB') ?: 8791);
$gapi   = "http://127.0.0.1:$puerto";
$edumeg = 'http://127.0.0.1:' . ($puerto + 1);
$clave  = str_repeat('ab', 32);
$tmp    = sys_get_temp_dir() . '/gapi_portal_' . getmypid();
mkdir("$tmp/sesiones", 0700, true);
$con = ['host' => getenv('GAPI_TEST_HOST') ?: '127.0.0.1', 'port' => getenv('GAPI_TEST_PORT') ?: '3306',
        'user' => getenv('GAPI_TEST_USER') ?: 'root', 'pass' => getenv('GAPI_TEST_PASS') ?: ''];
$db = new PDO("mysql:host={$con['host']};port={$con['port']};dbname=$base;charset=utf8mb4", $con['user'], $con['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// ── Datos inventados ─────────────────────────────────────────────────────────
$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['alumnos_acceso', 'anotaciones_anecdoticas', 'resultado_final', 'resultado_etapa', 'calificaciones', 'tareas', 'etapas',
          'materia_curso', 'materias', 'alumnos', 'cursos', 'anios_academicos', 'profesores'] as $t) $db->exec("DELETE FROM `$t`");
$db->exec('SET FOREIGN_KEY_CHECKS = 1');
$poner = function (string $tabla, array $f) use ($db): int {
    $db->prepare("INSERT INTO `$tabla` (`" . implode('`,`', array_keys($f)) . '`) VALUES (' . rtrim(str_repeat('?,', count($f)), ',') . ')')
       ->execute(array_values($f));
    return (int)$db->lastInsertId();
};
$anio   = $poner('anios_academicos', ['anio' => 2026, 'activo' => 1]);
$viejo  = $poner('anios_academicos', ['anio' => 2025, 'activo' => 0]);
$grado  = (int)$db->query('SELECT id FROM grados WHERE orden = 10')->fetchColumn();
$rol    = (int)$db->query('SELECT id FROM roles ORDER BY nivel_jerarquia LIMIT 1')->fetchColumn();
$prof   = $poner('profesores', ['nombre' => 'Docente', 'apellido' => 'De Prueba', 'email' => 'docente@example.com',
                                'password_hash' => password_hash('clave-docente', PASSWORD_BCRYPT), 'rol_id' => $rol]);
$curso  = fn(string $sec, int $a) => $poner('cursos', ['nombre' => "1$sec", 'ciclo' => 'Educación Media', 'grado_id' => $grado, 'anio_academico_id' => $a, 'seccion' => $sec]);
$cursoA = $curso('A', $anio); $cursoB = $curso('B', $anio); $cursoV = $curso('A', $viejo);
$alumno = fn(string $n, ?string $c, int $cu) => $poner('alumnos', ['nombre_completo' => $n, 'email' => $c, 'curso_id' => $cu]);
$ana    = $alumno('Ejemplo, Ana', 'Ana.Ejemplo@example.com', $cursoA);
$beto   = $alumno('Modelo, Beto', 'beto@example.com', $cursoA);
$alumno('Uno, Carla', 'repetido@example.com', $cursoA);
$alumno('Dos, Diego', 'repetido@example.com', $cursoB);
$anaVieja = $alumno('Ejemplo, Ana', 'ana.ejemplo@example.com', $cursoV);

$plan = [
    'Informática' => [[['Guía de Word', 'CP', 5, 1, 4], ['Trabajo con estilos', 'CP', 8, 1, 7], ['Presentación oral', 'CD', 6, 1, 6], ['Práctica opcional', 'CP', 3, 0, 2], ['Puntos extra', 'CP', 0, 1, 1]],
                      [['Planilla de costos', 'CP', 10, 1, 9], ['Fórmulas y gráficos', 'CI', 8, 1, 6], ['Proyecto final', 'CD', 12, 1, null]]],
    'Matemática'  => [[['Ejercicios de álgebra', 'CP', 10, 1, 8]], [['Funciones', 'CP', 10, 1, 7], ['Prueba escrita', 'CI', 15, 1, 11]]],
    'Lengua'      => [[['Ensayo', 'CP', 10, 1, 10]], [['Análisis de cuento', 'CP', 12, 1, 10]]],
    'Historia'    => [[], []],
];
foreach ($plan as $nombre => $etapas) {
    $m  = $poner('materias', ['nombre' => $nombre, 'ciclo' => 'Educación Media']);
    $mc = $poner('materia_curso', ['materia_id' => $m, 'curso_id' => $cursoA, 'profesor_id' => $prof]);
    foreach ($etapas as $i => $tareas) {
        $et = $poner('etapas', ['materia_curso_id' => $mc, 'nombre' => ($i + 1) . ' etapa', 'orden' => $i + 1]);
        foreach ($tareas as $k => [$n, $cat, $max, $suma, $pts]) {
            $t = $poner('tareas', ['etapa_id' => $et, 'nombre' => $n, 'categoria' => $cat, 'puntaje_maximo' => $max, 'cuenta_puntaje' => $suma,
                                   'fecha_entrega' => sprintf('2026-%02d-%02d', $i ? 9 : 4, 5 + 5 * $k)]);
            if ($pts !== null) $poner('calificaciones', ['tarea_id' => $t, 'alumno_id' => $ana, 'puntos_obtenidos' => $pts, 'comentarios' => 'RESERVADO-comentario']);
            $poner('calificaciones', ['tarea_id' => $t, 'alumno_id' => $beto, 'puntos_obtenidos' => 3, 'comentarios' => 'RESERVADO-beto']);
        }
        if ($nombre === 'Matemática' && $i === 0) // total ajustado a mano por el docente
            $poner('resultado_etapa', ['alumno_id' => $ana, 'etapa_id' => $et, 'puntaje_total' => 9, 'nota' => 5, 'responsabilidad' => 'MB', 'integracion' => 'E', 'observacion' => 'RESERVADO-observacion']);
        if ($nombre === 'Lengua' && $i === 1) // fila creada solo por Responsabilidad: su 0 no es un total
            $poner('resultado_etapa', ['alumno_id' => $ana, 'etapa_id' => $et, 'puntaje_total' => 0, 'nota' => null, 'responsabilidad' => 'MB']);
    }
    $poner('resultado_final', ['alumno_id' => $ana, 'materia_curso_id' => $mc, 'anio' => 2026, 'nota_final' => 4, 'observaciones' => 'RESERVADO-final']);
    $poner('anotaciones_anecdoticas', ['alumno_id' => $ana, 'materia_curso_id' => $mc, 'tipo' => 'observacion', 'fecha' => '2026-09-10', 'texto' => 'RESERVADO-anotacion']);
}
$cfg = $db->prepare('REPLACE INTO configuracion (clave, valor) VALUES (?, ?)');
$configurar = function (string $url, string $c) use ($cfg) { $cfg->execute(['alumnos_edumeg_url', $url]); $cfg->execute(['alumnos_edumeg_clave', $c]); };
$configurar('', '');

// ── Servidores ───────────────────────────────────────────────────────────────
// Copia aparte del sitio con su propio .env, para no tocar el del repositorio
$sitio = "$tmp/sitio";
mkdir($sitio);
foreach (['Controladores', 'Modelos', 'Vistas', 'config', 'css', 'js', 'lib', 'index.php'] as $x) exec('cp -r ' . escapeshellarg("$raiz/$x") . ' ' . escapeshellarg($sitio));
file_put_contents("$sitio/.env", "APP_ENV=pruebas\nDB_HOST={$con['host']}\nDB_PORT={$con['port']}\nDB_NAME=$base\nDB_USER={$con['user']}\nDB_PASS={$con['pass']}\n");
file_put_contents("$tmp/router.php", '<?php if (is_file($_SERVER["DOCUMENT_ROOT"] . parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH))) return false; require $_SERVER["DOCUMENT_ROOT"] . "/index.php";');
$nada = [['file', '/dev/null', 'r'], ['file', "$tmp/salida", 'a'], ['file', "$tmp/salida", 'a']];
$procesos = [
    proc_open([PHP_BINARY, '-d', "session.save_path=$tmp/sesiones", '-d', "sys_temp_dir=$tmp", '-S', "127.0.0.1:$puerto", '-t', $sitio, "$tmp/router.php"], $nada, $_),
    proc_open([PHP_BINARY, '-S', '127.0.0.1:' . ($puerto + 1), __DIR__ . '/apoyo/edumeg_simulado.php'], $nada, $_, null,
        getenv() + ['EDUMEG_SIM_DIR' => $tmp, 'EDUMEG_SIM_CLAVE' => $clave]),
];
$cuentas = [
    'ana.ejemplo@example.com' => ['id' => 101, 'clave' => 'clave-ana', 'nombre' => 'Ejemplo, Ana'],
    'repetido@example.com'    => ['id' => 303, 'clave' => 'clave-rep', 'nombre' => 'Uno, Carla'],
    'nadie@example.com'       => ['id' => 404, 'clave' => 'clave-nadie', 'nombre' => 'Nadie'],
    'docente@example.com'     => ['id' => 505, 'clave' => 'clave-ajena', 'nombre' => 'Impostor'],
    'temporal@example.com'    => ['estado' => 409, 'error' => 'Elegí tu contraseña en EduMeg.'],
    'frenado@example.com'     => ['estado' => 429, 'error' => 'Demasiados intentos en EduMeg.'],
    'caido@example.com'       => ['estado' => 500, 'error' => 'detalle interno'],
];
$guardarCuentas = function () use (&$cuentas, $tmp) { file_put_contents("$tmp/cuentas", json_encode($cuentas)); };
$guardarCuentas();
/** Navegador mínimo con cookies propias. */
$navegador = function () use ($gapi): Closure {
    $ch = curl_init(); curl_setopt($ch, CURLOPT_COOKIEFILE, '');
    return function (string $ruta, ?array $post = null, bool $seguir = true) use ($ch, $gapi): array {
        curl_setopt_array($ch, [CURLOPT_URL => str_starts_with($ruta, 'http') ? $ruta : $gapi . $ruta, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => $seguir, CURLOPT_TIMEOUT => 15]);
        $post === null ? curl_setopt($ch, CURLOPT_HTTPGET, true) : curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
        $html = (string)curl_exec($ch);
        return ['html' => $html, 'estado' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'url' => curl_getinfo($ch, CURLINFO_EFFECTIVE_URL), 'destino' => (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL)];
    };
};
$csrf = fn(string $html) => preg_match('/name="_csrf" value="([a-f0-9]+)"/', $html, $x) ? $x[1] : '';
/** Usa el formulario de inicio de sesión de siempre. */
$entrar = function (Closure $n, string $correo, string $pass) use ($csrf): array {
    $n('/logout');
    return $n('/login', ['_csrf' => $csrf($n('/login')['html']), 'email' => $correo, 'contrasena' => $pass]);
};
$enLogin = fn(array $r, string $texto) => str_ends_with($r['url'], '/login') && str_contains($r['html'], $texto);
$sinFreno = fn() => array_map('unlink', glob("$tmp/gapi_login_*") ?: []);

try {
    for ($i = 0; $i < 60 && (!@fsockopen('127.0.0.1', $puerto) || !@fsockopen('127.0.0.1', $puerto + 1)); $i++) usleep(50000);

    $a = $navegador();
    comprobar($enLogin($entrar($a, 'ana.ejemplo@example.com', 'clave-ana'), 'Email o contraseña incorrectos') && !is_file("$tmp/pedidos"), 'Sin configurar, no entran alumnos ni se consulta EduMeg');
    $configurar($edumeg, $clave);
    comprobar(!preg_match('/edumeg|alumno/i', $a('/login')['html']), 'El inicio de sesión no tiene botones ni enlaces aparte');
    comprobar($enLogin($navegador()('/alumno'), 'Iniciá sesión'), 'Sin ingresar no se ven puntajes');
    comprobar(str_ends_with($entrar($a, 'ana.ejemplo@example.com', 'clave-ana')['url'], '/alumno'), 'Entra directo desde el formulario de siempre con su cuenta de EduMeg');
    comprobar(str_ends_with($a('/login')['url'], '/alumno'), 'Con la sesión abierta, el inicio lleva a sus puntajes');

    $d = $navegador(); $n = count(file("$tmp/pedidos"));
    comprobar(str_ends_with($entrar($d, 'docente@example.com', 'clave-docente')['url'], '/inicio'), 'El docente entra como siempre');
    comprobar($enLogin($entrar($d, 'docente@example.com', 'clave-ajena'), 'incorrectos') && count(file("$tmp/pedidos")) === $n, 'Una cuenta docente nunca se consulta en EduMeg');
    foreach (['ana.ejemplo@example.com' => 'Email o contraseña incorrectos', 'temporal@example.com' => 'Elegí tu contraseña en EduMeg', 'frenado@example.com' => 'Demasiados intentos en EduMeg', 'caido@example.com' => 'No se pudo ingresar en este momento'] as $correo => $texto) {
        comprobar($enLogin($entrar($d, $correo, 'mal'), $texto), "Avisa: $texto");
    }
    comprobar(!str_contains($d('/login')['html'], 'detalle interno'), 'No muestra errores internos');

    // El freno por IP del personal no deja afuera a los alumnos, que comparten la conexión del colegio
    for ($i = 0; $i < 8; $i++) $entrar($d, 'ana.ejemplo@example.com', 'mal');
    comprobar(str_ends_with($entrar($d, 'docente@example.com', 'clave-docente')['url'], '/inicio'), 'Los errores de los alumnos no bloquean al docente');
    for ($i = 0; $i < 5; $i++) $entrar($d, 'docente@example.com', 'mal');
    comprobar($enLogin($entrar($d, 'docente@example.com', 'clave-docente'), 'Demasiados intentos fallidos'), 'El freno del personal sigue igual');
    comprobar(str_ends_with($entrar($navegador(), 'ana.ejemplo@example.com', 'clave-ana')['url'], '/alumno'), 'Ese freno no afecta a los alumnos');
    $sinFreno();
    $entrar($d, 'docente@example.com', 'clave-docente');
    comprobar(str_contains($d('/alumnos/accesos')['html'], 'ana.ejemplo@example.com'), 'El personal ve qué alumnos entraron');

    $r2 = $a('/alumno'); $r1 = $a('/alumno?etapa=1');
    comprobar($r2['estado'] === 200 && str_contains($r2['html'], 'Planilla de costos') && !str_contains($r2['html'], 'Guía de Word'), 'Ve sus puntajes y arranca en la etapa con datos más reciente');
    comprobar(str_contains($r2['html'], '<b>15</b> de 30 puntos') && str_contains($r2['html'], 'Sin puntaje') && str_contains($r2['html'], '2 de 3 trabajos'), 'Suma los trabajos y distingue lo que no tiene puntaje');
    comprobar(str_contains($r1['html'], '<b>18</b> de 19 puntos') && str_contains($r1['html'], 'No suma al total') && str_contains($r1['html'], '+1</b> extra'), 'Lo excluido no suma y los puntos extra sí');
    comprobar(str_contains($r1['html'], '<b>9</b> de 10 puntos'), 'Respeta el total ajustado por el docente');
    comprobar(str_contains($r2['html'], '<b>10</b> de 12 puntos'), 'Una fila sin calcular no pisa el total con 0');
    foreach ([$r1, $r2] as $r) {
        $texto = strip_tags($r['html']);
        comprobar(!preg_match('/RESERVADO|\bnotas?\b|calificaci|responsabilidad|integraci|observaci|aprob|aplaz|escala/iu', $r['html']) && !str_contains($texto, 'Beto'),
            'La página no contiene notas, comentarios, observaciones ni datos de otros');
    }
    comprobar(str_contains($a("/alumno?id=$beto&alumno_id=$beto&correo=beto@example.com")['html'], 'Ejemplo, Ana'), 'Cambiar la dirección no muestra a otro alumno');

    // Con la sesión del alumno, ninguna otra sección de GAPI responde
    $abiertas = [];
    require_once "$raiz/config/helpers.php";
    preg_match_all("~^\s*'(/[^']*)'\s*=>\s*\['(Controlador\w+)'~m", file_get_contents("$raiz/config/rutas.php"), $rutas, PREG_SET_ORDER);
    $token = '';
    foreach (glob("$tmp/sesiones/sess_*") as $s) { // el token válido de una sesión de alumno, para que CSRF no tape el control de acceso
        if (preg_match('/csrf_token\|s:64:"(\w+)".*alumno\|/s', (string)file_get_contents($s), $x)) $tokens[] = $x[1];
    }
    foreach ($tokens as $x) if (!str_contains($a('/perfil/editar', ['_csrf' => $x])['html'], 'Verificación de seguridad')) $token = $x;
    comprobar($token !== '', 'El control de las demás secciones usa un token válido');
    foreach ($rutas as [, $ruta, $clase]) {
        if (in_array($ruta, ['/alumno', '/', '/login', '/logout', '/registro'], true)) continue;
        foreach ([null, ['_csrf' => $token, 'id' => $ana]] as $post) {
            $r = $a($ruta . ($post ? '' : "?id=$ana"), $post, false);
            $rechazo = in_array($r['estado'], [403, 404], true) || ($r['estado'] === 302 && preg_match('~/(login|inicio|alumno)$~', $r['destino']));
            if (!$rechazo || str_contains($r['html'], 'RESERVADO')) $abiertas[] = ($post ? 'POST ' : 'GET ') . "$ruta ({$r['estado']})";
        }
    }
    comprobar($abiertas === [], 'El alumno no entra a ninguna otra sección (' . count($rutas) . ' rutas)' . ($abiertas ? ': ' . implode(', ', $abiertas) : ''));
    comprobar($a('/alumno')['estado'] === 200, 'Su sesión sigue sirviendo solo para sus puntajes');

    $c = $navegador(); $cuentas['ana.ejemplo@example.com']['id'] = 202; $guardarCuentas();
    comprobar($enLogin($entrar($c, 'ana.ejemplo@example.com', 'clave-ana'), 'otra cuenta de EduMeg'), 'Otra cuenta de EduMeg con el mismo correo no entra');
    comprobar($enLogin($entrar($c, 'repetido@example.com', 'clave-rep'), 'No encontramos tus puntajes'), 'Un correo compartido por dos alumnos no muestra datos de ninguno');
    comprobar($enLogin($entrar($c, 'nadie@example.com', 'clave-nadie'), 'No encontramos tus puntajes'), 'Un correo que no está en GAPI no entra');

    // Alumno y docente en el mismo navegador, sin cerrar sesión: ninguno hereda la del otro
    $cuentas['ana.ejemplo@example.com']['id'] = 101; $guardarCuentas();
    $t = $csrf($d('/perfil/contrasena')['html']);
    $d('/login', ['_csrf' => $t, 'email' => 'ana.ejemplo@example.com', 'contrasena' => 'clave-ana']);
    comprobar(str_contains($d('/alumno')['html'], 'Mis puntajes') && !str_contains($d('/inicio')['html'], 'Planilla</span>') && str_ends_with($d('/inicio')['url'], '/alumno'), 'El ingreso del alumno cierra la sesión docente');
    comprobar(str_ends_with($entrar($d, 'docente@example.com', 'clave-docente')['url'], '/inicio') && !str_contains($d('/alumno')['html'], 'Mis puntajes'), 'El ingreso docente no conserva la del alumno');

    $d('/alumnos/accesos/desvincular', ['_csrf' => $csrf($d('/alumnos/accesos')['html']), 'correo' => 'ana.ejemplo@example.com']);
    $cuentas['ana.ejemplo@example.com']['id'] = 202; $guardarCuentas();
    comprobar(str_ends_with($entrar($c, 'ana.ejemplo@example.com', 'clave-ana')['url'], '/alumno') && $enLogin($a('/alumno'), 'otra cuenta'), 'Al desvincular, entra la cuenta nueva y la anterior deja de ver los puntajes');
    $c('/logout');
    comprobar($enLogin($c('/alumno'), 'Iniciá sesión'), 'Salir cierra la sesión');
    comprobar(!preg_match('/clave-(ana|docente)/', (string)@file_get_contents("$tmp/salida")), 'Las contraseñas no quedan en los registros');
    comprobar(!preg_match('/(Fatal|Warning|Deprecated|Notice).*alumno/i', (string)@file_get_contents("$tmp/salida")), 'Sin errores de PHP');
    echo "Vista de alumnos verificada.\n";
    if (getenv('GAPI_TEST_DEJAR')) { echo "$gapi abierto; Enter para cerrar.\n"; fgets(STDIN); }
} finally {
    foreach ($procesos as $p) proc_terminate($p);
    exec('rm -rf ' . escapeshellarg($tmp));
}
