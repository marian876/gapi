<?php
declare(strict_types=1);
require __DIR__.'/../Modelos/ClienteEduMeg.php';
require __DIR__.'/../Modelos/ClienteAplicacion.php';

function comprobar(bool $ok, string $mensaje): void
{
    if (!$ok) throw new RuntimeException($mensaje);
    echo "✓ {$mensaje}\n";
}

comprobar(ClienteAplicacion::escalar(150, 200, 10) === 8 && ClienteAplicacion::escalar(0, 200, 10) === 0 && ClienteAplicacion::escalar(3, 4, 4) === 3,
    'Lleva el puntaje a la escala de la tarea');
comprobar(ClienteAplicacion::escalar(250, 200, 10) === 10 && ClienteAplicacion::escalar(5, 0, 10) === null && ClienteAplicacion::escalar('x', 200, 10) === null,
    'No supera el máximo ni acepta datos inválidos');
$id = ClienteAplicacion::idExterno('juegooffice', 5, 'unidad-1');
comprobar(ClienteAplicacion::leerIdExterno($id) === ['app' => 'juegooffice', 'curso' => 5, 'indicador' => 'unidad-1']
    && ClienteAplicacion::leerIdExterno('edumeg:5:x') === null && ClienteEduMeg::leerIdExterno($id) === null && ClienteAplicacion::leerIdExterno(null) === null,
    'No confunde las tareas de cada aplicación con las de EduMeg');
$estudiantes = [['email' => 'ANA@x.py', 'scores' => ['l' => 100]], ['email' => 'luis@x.py', 'scores' => ['l' => null]]];
$alumnos = [['id' => 1, 'nombre_completo' => 'Ana', 'email' => 'ana@x.py'], ['id' => 2, 'nombre_completo' => 'Luis', 'email' => 'luis@x.py']];
$plan = ClienteEduMeg::prepararPuntajes(ClienteAplicacion::escalarEstudiantes($estudiantes, 'l', 200, 10), $alumnos, 'l', 10);
comprobar($plan['actualizaciones'] === [1 => 5, 2 => null], 'Quien no jugó queda sin puntaje, no con cero');
