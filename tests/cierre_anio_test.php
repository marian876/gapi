<?php
declare(strict_types=1);
/**
 * Cierre del año (Modelos/CierreAnio.php) contra una base MySQL/MariaDB de PRUEBA, que el test vacía.
 *   GAPI_TEST_DB=gapi_test GAPI_TEST_USER=gapi GAPI_TEST_PASS=gapi php tests/cierre_anio_test.php
 * La base necesita el esquema de database/ (esquema.sql + actualizar.sql). Sin GAPI_TEST_DB no corre.
 */
$base = getenv('GAPI_TEST_DB');
if (!$base) { echo "— Sin GAPI_TEST_DB: se omite (necesita una base de prueba).\n"; exit(0); }
define('APP_ENV', 'desarrollo');
define('DB_HOST', getenv('GAPI_TEST_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('GAPI_TEST_PORT') ?: '3306');
define('DB_NAME', $base);
define('DB_USER', getenv('GAPI_TEST_USER') ?: 'root');
define('DB_PASS', getenv('GAPI_TEST_PASS') ?: '');
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../Modelos/ModeloBase.php';
require __DIR__ . '/../Modelos/CierreAnio.php';

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) throw new RuntimeException($mensaje);
    echo "✓ {$mensaje}\n";
}

$db = Database::conexion();
$db->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['calificaciones', 'materia_curso', 'materias', 'alumnos', 'cursos', 'anios_academicos', 'profesores'] as $t) $db->exec("DELETE FROM `$t`");
$db->exec('SET FOREIGN_KEY_CHECKS = 1');
$grado = fn(string $n) => (int)$db->query("SELECT id FROM grados WHERE orden = " . ['9g' => 9, '1a' => 10, '2a' => 11, '3a' => 12][$n])->fetchColumn();
$db->exec("INSERT INTO anios_academicos (anio, activo) VALUES (2026, 1)");
$anio = (int)$db->lastInsertId();
$rol = (int)$db->query("SELECT id FROM roles ORDER BY nivel_jerarquia LIMIT 1")->fetchColumn();
$db->exec("INSERT INTO profesores (nombre, apellido, email, password_hash, rol_id) VALUES ('Ana','Docente','ana@example.com','x',$rol)");
$prof = (int)$db->lastInsertId();
$curso = function (string $g, ?int $esp, string $sec) use ($db, $grado, $anio): int {
    $db->prepare('INSERT INTO cursos (nombre, ciclo, grado_id, anio_academico_id, especialidad_id, seccion) VALUES (?,?,?,?,?,?)')
        ->execute([$g . $sec, 'Educación Media', $grado($g), $anio, $esp, $sec]);
    return (int)$db->lastInsertId();
};
$c9 = $curso('9g', null, 'A'); $c1 = $curso('1a', 1, 'A'); $c2 = $curso('2a', 1, 'A'); $c3 = $curso('3a', 1, 'A'); $c1b = $curso('1a', 2, 'A');
$alumno = function (string $nombre, int $curso) use ($db): int {
    $db->prepare('INSERT INTO alumnos (nombre_completo, email, curso_id) VALUES (?,?,?)')->execute([$nombre, strtolower($nombre) . '@example.com', $curso]);
    return (int)$db->lastInsertId();
};
$a9 = $alumno('Nueve', $c9); $a1 = $alumno('Uno', $c1); $a2 = $alumno('Dos', $c2); $a3 = $alumno('Tres', $c3); $alumno('UnoB', $c1b);
$db->exec("INSERT INTO materias (nombre, ciclo, especialidad_id) VALUES ('Informática','Educación Media',1)");
$mat = (int)$db->lastInsertId();
$db->exec("INSERT INTO materia_curso (materia_id, curso_id, profesor_id) VALUES ($mat, $c2, $prof)");

$_SESSION = ['profesor_id' => $prof];
$cierre = new CierreAnio();
$plan = $cierre->plan();
$por = array_column($plan['cursos'], null, 'id');
comprobar($plan['anio'] === 2026 && $plan['nuevo'] === 2027 && $plan['copiaCursos'], 'Plan: de 2026 a 2027, copiando los cursos');
comprobar($por[$c1]['accion'] === 'pasa' && $por[$c2]['accion'] === 'pasa' && $por[$c3]['accion'] === 'egresa', '1.º y 2.º pasan; 3.º egresa');
comprobar($por[$c9]['accion'] === 'sin_destino' && $por[$c1b]['accion'] === 'sin_destino', 'Sin curso con la misma sección y especialidad, avisa que no pasan');

$r = $cierre->armarRespaldo();
$zip = new ZipArchive(); $zip->open($r['archivo']);
$sql = (string)$zip->getFromName('gapi-2026.sql'); $zip->close();
comprobar(str_contains($sql, 'CREATE TABLE `alumnos`') && str_contains($sql, "'tres@example.com'"), 'El respaldo trae la estructura y los datos');

$fallo = ''; try { $cierre->cerrar(2026); } catch (RuntimeException $e) { $fallo = $e->getMessage(); }
comprobar(str_contains($fallo, '2027'), 'Hay que escribir el año nuevo para confirmar');
$res = $cierre->cerrar(2027);
comprobar($res['pasaron'] === 2 && $res['egresaron'] === 1 && $res['sinDestino'] === 2 && $res['cursos'] === 5, 'Pasan 2, egresa 1 y 2 sin destino; se copiaron 5 cursos');
$nuevo = (int)$db->query('SELECT id FROM anios_academicos WHERE anio = 2027 AND activo = 1')->fetchColumn();
comprobar($nuevo > 0 && (int)$db->query('SELECT COUNT(*) FROM anios_academicos WHERE activo = 1')->fetchColumn() === 1, '2027 queda como único año activo');
$en = fn(string $g) => $db->query("SELECT GROUP_CONCAT(a.nombre_completo ORDER BY a.nombre_completo) FROM alumnos a JOIN cursos c ON c.id = a.curso_id
    WHERE c.anio_academico_id = $nuevo AND c.grado_id = " . $grado($g) . " AND c.especialidad_id = 1")->fetchColumn();
comprobar($en('2a') === 'Uno' && $en('3a') === 'Dos' && $en('1a') === null, 'En 2027: Uno en 2.º, Dos en 3.º; 1.º queda vacío para los nuevos');
comprobar((int)$db->query("SELECT COUNT(*) FROM alumnos WHERE curso_id IN ($c9,$c1,$c2,$c3,$c1b)")->fetchColumn() === 5, '2026 conserva a todos sus alumnos en sus cursos');
comprobar((int)$db->query("SELECT COUNT(*) FROM materia_curso mc JOIN cursos c ON c.id = mc.curso_id WHERE c.anio_academico_id = $nuevo AND c.grado_id = " . $grado('2a') . " AND mc.profesor_id = $prof")->fetchColumn() === 1,
    'Se copió la asignación de materia y docente');
comprobar((int)$db->query("SELECT especialidad_id FROM cursos WHERE anio_academico_id = $nuevo AND grado_id = " . $grado('1a') . " AND especialidad_id = 2")->fetchColumn() === 2, 'Los cursos copiados conservan la especialidad');
comprobar(!is_file($r['archivo']), 'El respaldo se borra del servidor después del cierre');
