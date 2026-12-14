<?php
declare(strict_types=1);
require __DIR__.'/../Modelos/ClienteEduMeg.php';

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) throw new RuntimeException($mensaje);
    echo "✓ {$mensaje}\n";
}

comprobar(ClienteEduMeg::puntajeEntero(0) === 0 && ClienteEduMeg::puntajeEntero(5.0) === 5,
    'Acepta cero y puntos enteros sin modificar su valor');
foreach ([0.5, 2.75, -1, INF, 'nota', null] as $invalido) {
    comprobar(ClienteEduMeg::puntajeEntero($invalido) === null, 'No convierte valores decimales o inválidos');
}
$estudiantes = [
    ['email'=>'ANA@example.com','scores'=>['eval'=>2]],
    ['email'=>'beto@example.com','scores'=>['eval'=>0]],
    ['email'=>'carla@example.com','scores'=>['eval'=>null]],
    ['email'=>'diana@example.com','scores'=>['eval'=>2.5]],
    ['email'=>'elisa@example.com','scores'=>['eval'=>6]],
    ['email'=>'fede@example.com','scores'=>[]],
    ['email'=>'duplicado@example.com','scores'=>['eval'=>4]],
    ['email'=>'dup-edumeg@example.com','scores'=>['eval'=>2]],
    ['email'=>'DUP-EDUMEG@example.com','scores'=>['eval'=>3]],
];
$alumnos = [
    ['id'=>1,'nombre_completo'=>'Ana','email'=>'ana@example.com'],
    ['id'=>2,'nombre_completo'=>'Beto','email'=>'beto@example.com'],
    ['id'=>3,'nombre_completo'=>'Carla','email'=>'carla@example.com'],
    ['id'=>4,'nombre_completo'=>'Diana','email'=>'diana@example.com'],
    ['id'=>5,'nombre_completo'=>'Elisa','email'=>'elisa@example.com'],
    ['id'=>6,'nombre_completo'=>'Fede','email'=>'fede@example.com'],
    ['id'=>7,'nombre_completo'=>'Guille','email'=>'no-existe@example.com'],
    ['id'=>8,'nombre_completo'=>'Hugo','email'=>'duplicado@example.com'],
    ['id'=>9,'nombre_completo'=>'Irene','email'=>'DUPLICADO@example.com'],
    ['id'=>10,'nombre_completo'=>'Julia','email'=>'dup-edumeg@example.com'],
];
$plan = ClienteEduMeg::prepararPuntajes($estudiantes, $alumnos, 'eval', 5);
comprobar($plan['actualizaciones'] === [1=>2,2=>0,3=>null], 'Asigna cada nota al alumno correcto y conserva el cero y la celda vacía');
comprobar(array_keys($plan['incompatibles']) === [4,5] && !array_key_exists(4,$plan['actualizaciones']) && !array_key_exists(5,$plan['actualizaciones']),
    'No actualiza un decimal ni un puntaje mayor al máximo');
comprobar(array_keys($plan['sinIndicador']) === [6] && array_keys($plan['sinCoincidir']) === [7],
    'Distingue indicadores ausentes y alumnos sin correo coincidente');
comprobar(array_keys($plan['correoRepetido']) === [8,9,10], 'No asigna notas si el correo está duplicado en alguno de los sistemas');
echo "Sincronización de puntajes de EduMeg verificada.\n";

// Puntos extra de EduMeg (OMAPA y los agregados a mano): máximo 0, se importan sin tope.
$extra = ['id' => 'puntos-extra', 'name' => 'Puntos extra', 'kind' => 'extra', 'maximum' => 0, 'extra' => true];
comprobar(ClienteEduMeg::esExtra($extra) && !ClienteEduMeg::esExtra(['id' => 'eval', 'kind' => 'capacity', 'maximum' => 5]), 'Reconoce el indicador de puntos extra');
comprobar(ClienteEduMeg::puntajeEntero($extra['maximum']) === 0, 'El indicador de puntos extra se vincula con máximo 0 (no agranda la escala)');
$planExtra = ClienteEduMeg::prepararPuntajes([['email' => 'ana@example.com', 'scores' => ['puntos-extra' => 2]]], [['id' => 1, 'nombre_completo' => 'Ana', 'email' => 'ana@example.com']], 'puntos-extra', null);
comprobar($planExtra['actualizaciones'] === [1 => 2] && $planExtra['incompatibles'] === [], 'Importa los puntos extra aunque superen el máximo 0');
