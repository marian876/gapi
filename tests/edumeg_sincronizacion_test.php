<?php
declare(strict_types=1);

// Prueba la sincronización del controlador con datos y API aislados. Los modelos de
// calificaciones se adaptan a SQLite; no accede a la base de datos de la plataforma.
final class Database
{
    private static ?PDO $db = null;
    public static function conexion(): PDO
    {
        return self::$db ??= new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    }
}
require __DIR__.'/../Modelos/ModeloBase.php';
require __DIR__.'/../Modelos/Configuracion.php';
require __DIR__.'/../Modelos/Tarea.php';
require __DIR__.'/../Modelos/Alumno.php';
require __DIR__.'/../Modelos/Escala.php';
require __DIR__.'/../Modelos/ClienteEduMeg.php';
require __DIR__.'/../Controladores/ControladorBase.php';
require __DIR__.'/../Controladores/ControladorAsignaciones.php';

class Calificacion extends ModeloBase
{
    public function listarGridPorEtapa(int $etapaId): array
    {
        $q=$this->db->prepare('SELECT c.* FROM calificaciones c JOIN tareas t ON t.id=c.tarea_id WHERE t.etapa_id=?');$q->execute([$etapaId]);
        $grid=[];foreach($q->fetchAll() as $r)$grid[(int)$r['alumno_id']][(int)$r['tarea_id']]=(int)$r['puntos_obtenidos'];return $grid;
    }
    public function guardarPuntos(int $tareaId,int $alumnoId,int $puntos): void
    {
        $this->db->prepare('INSERT INTO calificaciones VALUES (?,?,?) ON CONFLICT(tarea_id,alumno_id) DO UPDATE SET puntos_obtenidos=excluded.puntos_obtenidos')->execute([$tareaId,$alumnoId,$puntos]);
    }
    public function borrarPunto(int $tareaId,int $alumnoId): void
    {
        $this->db->prepare('DELETE FROM calificaciones WHERE tarea_id=? AND alumno_id=?')->execute([$tareaId,$alumnoId]);
    }
}
class ResultadoEtapa
{
    public static array $guardados=[];
    public function guardarGrades(int $alumnoId,int $etapaId,int $cp,int $ci,int $cd,int $total,int $nota): void
    {
        self::$guardados[$alumnoId]=compact('cp','ci','cd','total','nota');
    }
}
function checkSync(bool $ok,string $message): void
{
    if(!$ok)throw new RuntimeException($message);
    echo "✓ $message\n";
}

$dir=sys_get_temp_dir().'/gapi-edumeg-'.bin2hex(random_bytes(6));mkdir($dir);
$socket=stream_socket_server('tcp://127.0.0.1:0');$port=(int)substr(strrchr((string)stream_socket_get_name($socket,false),':'),1);fclose($socket);
$proc=proc_open([PHP_BINARY,'-S',"127.0.0.1:$port",'-t',$dir],[1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes);
try {
    for($i=0;$i<50;$i++){ $test=@fsockopen('127.0.0.1',$port,$errno,$err,1);if($test){fclose($test);break;}usleep(100000); }
    $_SESSION=['profesor_id'=>1];$db=Database::conexion();
    $db->exec('CREATE TABLE configuracion (clave TEXT PRIMARY KEY, valor TEXT)');
    $db->exec('CREATE TABLE alumnos (id INTEGER PRIMARY KEY, nombre_completo TEXT, nombre_registro TEXT, email TEXT, curso_id INTEGER)');
    $db->exec('CREATE TABLE tareas (id INTEGER PRIMARY KEY, etapa_id INTEGER, nombre TEXT, nombre_corto TEXT, categoria TEXT, puntaje_maximo INTEGER, cuenta_puntaje INTEGER, fecha_entrega TEXT, origen TEXT, tarea_externa_id TEXT)');
    $db->exec('CREATE TABLE calificaciones (tarea_id INTEGER, alumno_id INTEGER, puntos_obtenidos INTEGER, PRIMARY KEY(tarea_id,alumno_id))');
    $db->prepare('INSERT INTO configuracion VALUES (?,?)')->execute(['edumeg_url',"http://127.0.0.1:$port/notas.json"]);
    $db->prepare('INSERT INTO configuracion VALUES (?,?)')->execute(['edumeg_clave','clave-de-prueba']);
    $db->exec("INSERT INTO alumnos VALUES (1,'Ana',NULL,'ana@example.test',1),(2,'Luis',NULL,'luis@example.test',1),(3,'Carla',NULL,'carla@example.test',1)");
    $db->exec("INSERT INTO tareas VALUES (10,1,'Capacidad',NULL,'CP',5,1,NULL,'importado','edumeg:7:cap')");
    $db->exec('INSERT INTO calificaciones VALUES (10,1,1),(10,2,3),(10,3,4)');
    $control=(new ReflectionClass(ControladorAsignaciones::class))->newInstanceWithoutConstructor();
    $method=new ReflectionMethod(ControladorAsignaciones::class,'sincronizarEduMeg');
    $sync=static fn(bool $force=true)=>$method->invoke($control,1,1,$force);
    $write=static function(mixed $maximum,array $students,bool $withIndicator=true)use($dir):void {
        file_put_contents($dir.'/notas.json',json_encode(['ok'=>true,'indicators'=>$withIndicator?[['id'=>'cap','name'=>'Capacidad','maximum'=>$maximum]]:[],'students'=>$students]));
    };
    $students=static fn($ana,$luis,$carla)=>[
        ['email'=>'ANA@example.test','scores'=>['cap'=>$ana]],['email'=>'luis@example.test','scores'=>['cap'=>$luis]],['email'=>'carla@example.test','scores'=>['cap'=>$carla]],
    ];
    $grid=static fn()=>(new Calificacion())->listarGridPorEtapa(1);

    $write(5,$students(2,2.5,null));$warning=$sync();$marks=$grid();
    checkSync($marks[1][10]===2 && $marks[2][10]===3 && !isset($marks[3][10]) && str_contains($warning,'Luis'),
        'Actualiza enteros, conserva decimales sin redondear y distingue una nota vacía');
    checkSync(ResultadoEtapa::$guardados[1]['total']===2 && ResultadoEtapa::$guardados[2]['total']===3,
        'Recalcula los totales con los puntos realmente guardados');
    checkSync($sync(false)===$warning,'El aviso permanece visible durante la espera entre sincronizaciones');

    $missing=$students(0,2,3);$missing[1]['scores']=[];$write(5,$missing);$warning=$sync();$marks=$grid();
    checkSync($marks[1][10]===0 && $marks[2][10]===3 && $marks[3][10]===3 && str_contains($warning,'Faltó el dato'),
        'Un cero se guarda y un dato ausente conserva la nota anterior');

    $write(3,$students(1,2.5,2));$warning=$sync();$after=$grid();
    checkSync($after===$marks && (int)$db->query('SELECT puntaje_maximo FROM tareas WHERE id=10')->fetchColumn()===5 && str_contains($warning,'máximo pendiente'),
        'Un cambio de máximo no mezcla la escala nueva con notas imposibles de actualizar');
    $write(3,$students(1,2,3));$warning=$sync();$marks=$grid();
    checkSync($warning===null && $marks[1][10]===1 && $marks[2][10]===2 && $marks[3][10]===3 && (int)$db->query('SELECT puntaje_maximo FROM tareas WHERE id=10')->fetchColumn()===3,
        'Sincroniza un máximo nuevo cuando todas las notas son compatibles');

    $db->exec("UPDATE alumnos SET email='ana@example.test' WHERE id=2");
    $write(3,$students(3,2,0));$warning=$sync();$after=$grid();
    checkSync($after[1][10]===1 && $after[2][10]===2 && $after[3][10]===0 && str_contains($warning,'correos repetidos'),
        'Los correos duplicados no asignan puntos al alumno equivocado');
    $write(2.5,$students(2,2,2));$warning=$sync();
    checkSync($grid()===$after && str_contains($warning,'máximo'), 'No modifica una vinculación con máximo decimal');
    $write(3,$students(2,2,2),false);$warning=$sync();
    checkSync($grid()===$after && str_contains($warning,'no están disponibles'), 'Conserva las notas si el indicador deja de estar disponible');
    echo "Sincronización del controlador verificada.\n";
} finally {
    proc_terminate($proc);proc_close($proc);@unlink($dir.'/notas.json');@rmdir($dir);
}
