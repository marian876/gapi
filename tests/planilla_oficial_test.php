<?php
declare(strict_types=1);
/** Hojas "Planilla" (formato oficial) y estructura del .xlsx, con datos inventados: php tests/planilla_oficial_test.php */
require __DIR__ . '/../lib/ExportadorXlsx.php';
require __DIR__ . '/../lib/PlanillaOficial.php';
require __DIR__ . '/../Controladores/ControladorBase.php';
require __DIR__ . '/../Controladores/ControladorAsignaciones.php';

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) throw new RuntimeException($mensaje);
    echo "✓ {$mensaje}\n";
}

$alumnos = $res1 = $res2 = $final = [];
for ($i = 1; $i <= 30; $i++) {
    $alumnos[] = ['id' => $i, 'nombre_completo' => "Apellido$i, Nombre & Cía"];
    $res1[$i]  = ['cp_obtenido' => '20.00', 'ci_obtenido' => '4.00', 'cd_obtenido' => '3.00', 'puntaje_total' => '27.00',
                  'nota' => 3, 'responsabilidad' => 'MB', 'integracion' => 'E'];
    $res2[$i]  = ['cp_obtenido' => '99.00', 'ci_obtenido' => '7.00', 'cd_obtenido' => '6.00', 'puntaje_total' => '50.00',
                  'nota' => 5, 'responsabilidad' => 'B', 'integracion' => 'A'];
}
$res2[30] = ['cp_obtenido' => '0.00', 'ci_obtenido' => '0.00', 'cd_obtenido' => '0.00', 'puntaje_total' => '0.00',
             'nota' => null, 'responsabilidad' => null, 'integracion' => null];
$final[2] = ['ex_complementario' => 4, 'ex_regular' => null, 'observaciones' => 'Obs'];

$x = new ExportadorXlsx();
$x->nombrarHoja('Planilla');
PlanillaOficial::escribir($x, [
    'grado_nombre' => '1° Año', 'grado_orden' => 10, 'ciclo' => 'Educación Media', 'seccion' => 'A',
    'especialidad_nombre' => 'Batan', 'materia_nombre' => 'Informática', 'profesor_nombre' => 'Docente, Ana',
], 2026, $alumnos, $res1, $res2, $final, ['CP' => 24, 'CI' => 5, 'CD' => 5], ['CP' => 37, 'CI' => 8, 'CD' => 9]);
$x->nuevaHoja('Proceso');
$x->str(1, 1, 'Segunda hoja', 1);

$ruta = $argv[1] ?? tempnam(sys_get_temp_dir(), 'gapi_test_');
$x->guardar($ruta);
$zip = new ZipArchive();
$zip->open($ruta);
for ($i = 0; $i < $zip->numFiles; $i++) {
    $n = $zip->getNameIndex($i);
    if (preg_match('/\.(xml|rels)$/', $n) && !(new DOMDocument())->loadXML($zip->getFromIndex($i))) throw new RuntimeException("XML inválido: $n");
}
$ss = [];
foreach (simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'))->si as $si) $ss[] = (string)$si->t;
$v = [];
foreach (simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'))->sheetData->row as $row) {
    foreach ($row->c as $c) $v[(string)$c['r']] = (string)$c['t'] === 's' ? $ss[(int)$c->v] : (string)$c->v;
}
$hojas = [];
foreach (simplexml_load_string($zip->getFromName('xl/workbook.xml'))->sheets->sheet as $h) $hojas[] = (string)$h['name'];
$hoja1 = $zip->getFromName('xl/worksheets/sheet1.xml');
$zip->close();
if (!isset($argv[1])) unlink($ruta);

$fila = fn(int $r): array => array_map(fn($c) => $v[$c . $r] ?? null, ['H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V']);
comprobar($hojas === ['Planilla', 'Proceso'], 'dos hojas, primero la oficial');
comprobar($v['A7'] === 'Curso:  1º A - Batan' && $v['K6'] === 'Ciclo:  Batan-1' && $v['P8'] === 'Ana Docente', 'encabezado como en el modelo');
comprobar($v['P10'] === "C.DEP. 15%\n9" && $v['Q10'] === "C.INST. 15%\n8" && $v['R10'] === "Total\n54", 'máximos de la 2ª etapa en orden C.Prior, C.DEP, C.INST');
comprobar($fila(12) === ['20','3','4','27','3','MB','E','37','6','7','50','5','B','A','4'], 'puntajes en su columna y con tope');
comprobar($v['W13'] === '4' && $v['X13'] === '' && $v['Y13'] === 'Obs', 'exámenes y observaciones');
comprobar($v['A31'] === '20' && $v['B32'] === 'Fecha:' && $v['B34'] === 'Firma del Docente:' && $v['B35'] === '1º A - Batan' && $v['A36'] === '21', 'segunda página desde el alumno 21');
comprobar(str_contains($hoja1, '<brk id="34"'), 'salto de página después de la firma');
comprobar(array_slice($fila(45), 7) === array_fill(0, 8, ''), 'sin calificación en 2ª etapa quedan vacíos los puntajes y la final');
comprobar($v['B47'] === 'Fecha:' && $v['B49'] === 'Firma del Docente:', 'pie de la última página');
