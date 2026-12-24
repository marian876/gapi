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
    proc_open([PHP_BINARY, '-d', "session.save_path=$tmp/sesiones", '-S', "127.0.0.1:$puerto", '-t', $sitio, "$tmp/router.php"], $nada, $_),
    proc_open([PHP_BINARY, '-S', '127.0.0.1:' . ($puerto + 1), __DIR__ . '/apoyo/edumeg_simulado.php'], $nada, $_, null,
        getenv() + ['EDUMEG_SIM_DIR' => $tmp, 'EDUMEG_SIM_CLAVE' => $clave, 'EDUMEG_SIM_VUELTA' => "$gapi/alumno/volver"]),
];
$cuenta = fn(int $id, string $correo, string $n) => file_put_contents("$tmp/cuenta", json_encode(['id' => $id, 'email' => $correo, 'name' => $n, 'courseId' => null, 'courseName' => null]));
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

try {
    for ($i = 0; $i < 60 && (!@fsockopen('127.0.0.1', $puerto) || !@fsockopen('127.0.0.1', $puerto + 1)); $i++) usleep(50000);

    $a = $navegador();
    comprobar($a('/alumno/ingresar')['estado'] === 503 && !str_contains($a('/login')['html'], '/alumno/ingresar'), 'Sin configurar, el ingreso de alumnos está apagado');
    $configurar($edumeg, $clave);
    comprobar(str_contains($a('/login')['html'], '/alumno/ingresar'), 'Configurado, el inicio muestra el enlace para alumnos');
    comprobar($a('/alumno')['estado'] === 401, 'Sin ingresar no se ven puntajes');

    $cuenta(101, 'ana.ejemplo@example.com', 'Ejemplo, Ana');
    $r = $a('/alumno/ingresar');
    comprobar($r['estado'] === 403 && str_contains($r['html'], 'tiene que habilitarte') && !str_contains($r['html'], 'Informática'), 'El primer ingreso queda pendiente y no muestra puntajes');

    $d = $navegador();
    $r = $d('/login', ['_csrf' => $csrf($d('/login')['html']), 'email' => 'docente@example.com', 'contrasena' => 'clave-docente']);
    $r = $d('/alumnos/accesos');
    comprobar($r['estado'] === 200 && str_contains($r['html'], 'ana.ejemplo@example.com'), 'El personal ve el ingreso pendiente');
    $d('/alumnos/accesos/habilitar', ['_csrf' => $csrf($r['html']), 'cuentas' => ['999|ana.ejemplo@example.com']]);
    comprobar($a('/alumno')['estado'] === 403, 'Habilitar una cuenta distinta de la registrada no tiene efecto');
    $d('/alumnos/accesos/habilitar', ['_csrf' => $csrf($r['html']), 'cuentas' => ['101|ana.ejemplo@example.com']]);

    $r2 = $a('/alumno'); $r1 = $a('/alumno?etapa=1');
    comprobar($r2['estado'] === 200 && str_contains($r2['html'], 'Planilla de costos') && !str_contains($r2['html'], 'Guía de Word'), 'Habilitada, ve sus puntajes y arranca en la etapa con datos más reciente');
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
    $token = $csrf($a('/login')['html']);
    foreach ($rutas as [, $ruta, $clase]) {
        if (str_starts_with($ruta, '/alumno/') || in_array($ruta, ['/alumno', '/', '/login', '/logout', '/registro'], true)) continue;
        foreach ([null, ['_csrf' => $token, 'id' => $ana]] as $post) {
            $r = $a($ruta . ($post ? '' : "?id=$ana"), $post, false);
            $rechazo = in_array($r['estado'], [403, 404], true) || ($r['estado'] === 302 && preg_match('~/(login|inicio)$~', $r['destino']));
            if (!$rechazo || str_contains($r['html'], 'RESERVADO')) $abiertas[] = ($post ? 'POST ' : 'GET ') . "$ruta ({$r['estado']})";
        }
    }
    comprobar($abiertas === [], 'El alumno no entra a ninguna otra sección (' . count($rutas) . ' rutas)' . ($abiertas ? ': ' . implode(', ', $abiertas) : ''));
    comprobar($a('/alumno')['estado'] === 200, 'Su sesión sigue sirviendo solo para sus puntajes');

    // Pase de un solo uso y ligado a la sesión que lo pidió
    $b = $navegador();
    $ida = $b('/alumno/ingresar', null, false)['destino'];
    $vuelta = $b($ida, null, false)['destino'];
    comprobar($navegador()($vuelta)['estado'] === 400, 'El enlace de vuelta no sirve en otro navegador');
    comprobar($b($vuelta)['estado'] === 200 && $b($vuelta)['estado'] === 400, 'El pase sirve una sola vez');

    $c = $navegador(); $cuenta(202, 'ana.ejemplo@example.com', 'Otra, Persona');
    comprobar(str_contains($c('/alumno/ingresar')['html'], 'otra cuenta de EduMeg'), 'Otra cuenta de EduMeg con el mismo correo no entra');
    $cuenta(303, 'repetido@example.com', 'Uno, Carla');
    comprobar($c('/alumno/ingresar')['estado'] === 404, 'Un correo compartido por dos alumnos no muestra datos de ninguno');
    $cuenta(404, 'nadie@example.com', 'Nadie');
    comprobar($c('/alumno/ingresar')['estado'] === 404, 'Un correo que no está en GAPI no entra');

    // Un docente que usa el mismo navegador no le deja permisos al alumno
    $cuenta(101, 'ana.ejemplo@example.com', 'Ejemplo, Ana');
    $d('/alumno/ingresar');
    comprobar(str_contains($d('/alumno')['html'], 'Mis puntajes') && str_ends_with($d('/inicio')['url'], '/login'), 'El ingreso del alumno cierra la sesión docente');
    $d('/login', ['_csrf' => $csrf($d('/login')['html']), 'email' => 'docente@example.com', 'contrasena' => 'clave-docente']);
    comprobar($d('/alumno')['estado'] === 401 && $d('/inicio')['estado'] === 200, 'El ingreso docente cierra la del alumno');

    $d('/alumnos/accesos/quitar', ['_csrf' => $csrf($d('/alumnos/accesos')['html']), 'correo' => 'ana.ejemplo@example.com']);
    comprobar($a('/alumno')['estado'] === 403, 'Al quitar el acceso, deja de ver los puntajes enseguida');
    comprobar(str_contains($a('/alumno/salir')['html'], 'Cerraste') && $a('/alumno')['estado'] === 401, 'Salir cierra la sesión');
    comprobar(!preg_match('/(Fatal|Warning|Deprecated|Notice).*alumno/i', (string)@file_get_contents("$tmp/salida")), 'Sin errores de PHP');
    echo "Vista de alumnos verificada.\n";
    if (getenv('GAPI_TEST_DEJAR')) { echo "$gapi abierto; Enter para cerrar.\n"; fgets(STDIN); }
} finally {
    foreach ($procesos as $p) proc_terminate($p);
    exec('rm -rf ' . escapeshellarg($tmp));
}
