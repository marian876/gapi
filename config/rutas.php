<?php

$metodo = $_SERVER['REQUEST_METHOD'];
$ruta   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$ruta   = rtrim($ruta, '/') ?: '/';

$rutas = [
    'GET' => [
        '/'                  => ['ControladorAuth',     'mostrarLogin'],
        '/login'             => ['ControladorAuth',     'mostrarLogin'],
        '/logout'            => ['ControladorAuth',     'logout'],
        '/inicio'            => ['ControladorAuth',     'inicio'],
        // Vista de los alumnos
        '/alumno'            => ['ControladorPortalAlumno', 'puntajes'],
        '/alumno/ingresar'   => ['ControladorPortalAlumno', 'ingresar'],
        '/alumno/volver'     => ['ControladorPortalAlumno', 'volver'],
        '/alumno/salir'      => ['ControladorPortalAlumno', 'salir'],
        '/panel/nota'        => ['ControladorAuth',     'panelNota'],
        '/panel/variacion'       => ['ControladorAuth',               'panelVariacion'],
        '/registros/datos'       => ['ControladorRegistroAnecdotico', 'datos'],
        '/registros/anotaciones' => ['ControladorRegistroAnecdotico', 'anotaciones'],
        '/registros/notificaciones' => ['ControladorAplazados', 'registroNotificaciones'],
        '/registros/notificaciones/alumnos' => ['ControladorAplazados', 'registroNotificacionAlumnos'],
        '/registros/planilla'    => ['ControladorRegistroAnecdotico', 'planilla'],
        '/registros/importar'         => ['ControladorRegistroAnecdotico', 'importar'],
        '/registros/verificacion'     => ['ControladorRegistroAnecdotico', 'verificacion'],
        '/registros/biblioteca'       => ['ControladorRegistroAnecdotico', 'biblioteca'],
        '/registros/biblioteca/exportar' => ['ControladorRegistroAnecdotico', 'bibliotecaExportar'],
        '/alumnos/resumen'          => ['ControladorAlumnos', 'resumen'],
        '/alumnos/buscar'           => ['ControladorAlumnos', 'buscar'],
        // ADiversidad
        '/adiversidad'                    => ['ControladorADiversidad', 'lista'],
        '/adiversidad/ver'                => ['ControladorADiversidad', 'ver'],
        '/adiversidad/importar'           => ['ControladorADiversidad', 'importar'],
        // Perfil
        '/perfil'            => ['ControladorPerfil',   'ver'],
        '/perfil/editar'     => ['ControladorPerfil',   'editarForm'],
        '/perfil/contrasena' => ['ControladorPerfil',   'contrasenaForm'],
        // Usuarios
        '/usuarios'          => ['ControladorUsuarios', 'lista'],
        '/usuarios/crear'    => ['ControladorUsuarios', 'crearForm'],
        '/usuarios/editar'   => ['ControladorUsuarios', 'editarForm'],
        // Roles
        '/roles'             => ['ControladorRoles',    'lista'],
        '/roles/crear'       => ['ControladorRoles',    'crearForm'],
        '/roles/editar'      => ['ControladorRoles',    'editarForm'],
        '/roles/permisos'    => ['ControladorRoles',    'permisosForm'],
        // Materias
        '/materias'          => ['ControladorMaterias', 'lista'],
        '/materias/crear'    => ['ControladorMaterias', 'crearForm'],
        '/materias/editar'   => ['ControladorMaterias', 'editarForm'],
        // Colegio
        '/colegio/datos'        => ['ControladorColegio', 'datosForm'],
        // Sistema
        '/sistema/datos'        => ['ControladorSistema', 'datosForm'],
        // Bachilleratos
        '/bachilleratos'        => ['ControladorBachilleratos', 'lista'],
        '/bachilleratos/crear'  => ['ControladorBachilleratos', 'crearForm'],
        '/bachilleratos/editar' => ['ControladorBachilleratos', 'editarForm'],
        // Planilla (proceso diario) y Asignaciones (setup)
        '/planilla'            => ['ControladorAsignaciones', 'planilla'],
        '/asignaciones'        => ['ControladorAsignaciones', 'lista'],
        '/asignaciones/ver'            => ['ControladorAsignaciones', 'ver'],
        '/asignaciones/registro-multiple' => ['ControladorAsignaciones', 'registroMultiple'],
        '/asignaciones/exportar-final' => ['ControladorAsignaciones', 'exportarFinal'],
        '/asignaciones/exportar-etapa'  => ['ControladorAsignaciones', 'exportarEtapa'],
        '/asignaciones/importar'         => ['ControladorAsignaciones', 'importar'],
        '/asignaciones/importar-planilla'=> ['ControladorAsignaciones', 'importarPlanilla'],
        '/asignaciones/edumeg'           => ['ControladorAsignaciones', 'edumeg'],
        '/asignaciones/editar' => ['ControladorAsignaciones', 'editarForm'],
        // Escalas
        '/escalas'             => ['ControladorEscalas', 'lista'],
        // Aplazados
        '/aplazados'           => ['ControladorAplazados', 'lista'],
        '/aplazados/detalle'   => ['ControladorAplazados', 'detalle'],
        // Alumnos
        '/alumnos'             => ['ControladorAlumnos', 'lista'],
        '/alumnos/ver'         => ['ControladorAlumnos', 'ver'],
        '/alumnos/exportar'    => ['ControladorAlumnos', 'exportarCurso'],
        '/alumnos/accesos'     => ['ControladorPortalAlumno', 'accesos'],
        // Cursos
        '/cursos'                  => ['ControladorCursos', 'lista'],
        '/cursos/ver'              => ['ControladorCursos', 'ver'],
        '/cursos/secciones/nueva'   => ['ControladorCursos', 'nuevaSeccionForm'],
        '/cursos/secciones/editar'  => ['ControladorCursos', 'editarSeccionForm'],
        '/cursos/anio/nueva'       => ['ControladorCursos', 'anioNuevaForm'],
        '/cursos/anio/copiar-form' => ['ControladorCursos', 'anioCopiarForm'],
        '/cursos/anio/cerrar'      => ['ControladorCursos', 'cierreForm'],
        '/cursos/anio/respaldo'    => ['ControladorCursos', 'cierreDescargar'],
        // Registro y solicitudes
        '/registro'              => ['ControladorRegistro',   'formulario'],
        '/solicitudes'           => ['ControladorSolicitudes','lista'],
        // Admin: ver como
        '/admin/ver-como'        => ['ControladorAdmin', 'verComo'],
        '/admin/ver-como/salir'  => ['ControladorAdmin', 'salirVerComo'],
    ],
    'POST' => [
        '/login'                  => ['ControladorAuth',     'procesarLogin'],
        '/inicio/toggle-etapa'    => ['ControladorAuth',     'toggleEtapa'],
        // Perfil
        '/perfil/editar'          => ['ControladorPerfil',   'editarGuardar'],
        '/perfil/contrasena'      => ['ControladorPerfil',   'contrasenaGuardar'],
        // Usuarios
        '/usuarios/crear'         => ['ControladorUsuarios', 'crearGuardar'],
        '/usuarios/editar'        => ['ControladorUsuarios', 'editarGuardar'],
        '/usuarios/toggle-activo' => ['ControladorUsuarios', 'toggleActivo'],
        // Roles
        '/roles/crear'            => ['ControladorRoles',    'crearGuardar'],
        '/roles/editar'           => ['ControladorRoles',    'editarGuardar'],
        '/roles/permisos'         => ['ControladorRoles',    'permisosGuardar'],
        // Materias
        '/materias/crear'         => ['ControladorMaterias', 'crearGuardar'],
        '/materias/editar'        => ['ControladorMaterias', 'editarGuardar'],
        '/materias/eliminar'      => ['ControladorMaterias', 'eliminar'],
        // Colegio
        '/colegio/datos'              => ['ControladorColegio', 'datosGuardar'],
        // Sistema
        '/sistema/datos'              => ['ControladorSistema', 'datosGuardar'],
        // Bachilleratos
        '/bachilleratos/crear'        => ['ControladorBachilleratos', 'crearGuardar'],
        '/bachilleratos/editar'       => ['ControladorBachilleratos', 'editarGuardar'],
        '/bachilleratos/eliminar'     => ['ControladorBachilleratos', 'eliminar'],
        '/bachilleratos/toggle-activo'=> ['ControladorBachilleratos', 'toggleActivo'],
        // Asignaciones
        '/asignaciones/crear'         => ['ControladorAsignaciones', 'crear'],
        '/asignaciones/editar'        => ['ControladorAsignaciones', 'editarGuardar'],
        '/asignaciones/eliminar'      => ['ControladorAsignaciones', 'eliminar'],
        '/asignaciones/toggle-activo' => ['ControladorAsignaciones', 'toggleActivo'],
        '/asignaciones/guardar-grilla'=> ['ControladorAsignaciones', 'guardarGrilla'],
        '/asignaciones/guardar-final' => ['ControladorAsignaciones', 'guardarFinal'],
        '/asignaciones/agregar-tarea'     => ['ControladorAsignaciones', 'agregarTarea'],
        '/asignaciones/eliminar-tarea'    => ['ControladorAsignaciones', 'eliminarTarea'],
        '/asignaciones/eliminar-tareas'   => ['ControladorAsignaciones', 'eliminarTareas'],
        '/asignaciones/editar-tarea'      => ['ControladorAsignaciones', 'editarTarea'],
        '/asignaciones/toggle-cuenta-puntaje'    => ['ControladorAsignaciones', 'toggleCuentaPuntaje'],
        '/asignaciones/guardar-observacion-etapa'       => ['ControladorAsignaciones',        'guardarObservacionEtapa'],
        '/registros/datos/guardar'        => ['ControladorRegistroAnecdotico', 'datosGuardar'],
        '/registros/datos/eliminar'       => ['ControladorRegistroAnecdotico', 'datosEliminar'],
        '/registros/anotacion/guardar'    => ['ControladorRegistroAnecdotico', 'anotacionGuardar'],
        '/registros/notificaciones/guardar' => ['ControladorAplazados', 'registroNotificacionGuardar'],
        '/registros/notificaciones/crear'   => ['ControladorAplazados', 'registroNotificacionCrear'],
        '/registros/anotacion/eliminar'   => ['ControladorRegistroAnecdotico', 'anotacionEliminar'],
        '/registros/importar'                  => ['ControladorRegistroAnecdotico', 'importarProcesar'],
        '/registros/importar/confirmar'        => ['ControladorRegistroAnecdotico', 'importarConfirmar'],
        '/registros/verificacion/procesar'     => ['ControladorRegistroAnecdotico', 'verificarProcesar'],
        '/registros/biblioteca/guardar'        => ['ControladorRegistroAnecdotico', 'bibliotecaGuardar'],
        '/registros/biblioteca/eliminar'       => ['ControladorRegistroAnecdotico', 'bibliotecaEliminar'],
        '/registros/biblioteca/sincronizar'    => ['ControladorRegistroAnecdotico', 'bibliotecaSincronizar'],
        '/registros/biblioteca/normalizar'     => ['ControladorRegistroAnecdotico', 'normalizarTextos'],
        '/asignaciones/importar'                   => ['ControladorAsignaciones', 'importar'],
        '/asignaciones/importar-confirmar'         => ['ControladorAsignaciones', 'importarConfirmar'],
        '/asignaciones/importar-planilla'          => ['ControladorAsignaciones', 'importarPlanilla'],
        '/asignaciones/importar-planilla-confirmar'=> ['ControladorAsignaciones', 'importarPlanillaConfirmar'],
        '/asignaciones/edumeg-vincular'            => ['ControladorAsignaciones', 'edumegVincular'],
        '/asignaciones/edumeg-actualizar'          => ['ControladorAsignaciones', 'edumegActualizar'],
        // Escalas
        '/escalas/guardar'            => ['ControladorEscalas', 'guardar'],
        '/escalas/eliminar'           => ['ControladorEscalas', 'eliminar'],
        // Aplazados
        '/aplazados/guardar'          => ['ControladorAplazados', 'guardar'],
        // Alumnos
        // ADiversidad (POST)
        '/adiversidad/importar/procesar'  => ['ControladorADiversidad', 'importarProcesar'],
        '/adiversidad/importar/confirmar' => ['ControladorADiversidad', 'importarConfirmar'],
        '/adiversidad/editar'             => ['ControladorADiversidad', 'editarGuardar'],
        '/adiversidad/eliminar'           => ['ControladorADiversidad', 'eliminar'],
        '/adiversidad/informe/guardar'    => ['ControladorADiversidad', 'guardarInforme'],
        '/adiversidad/informe/eliminar'   => ['ControladorADiversidad', 'eliminarInforme'],
        '/alumnos/importar'                  => ['ControladorAlumnos', 'importar'],
        '/alumnos/importar-pdf-registro'     => ['ControladorAlumnos', 'importarPdfRegistro'],
        '/alumnos/editar'                    => ['ControladorAlumnos', 'editarAlumno'],
        '/alumnos/guardar-nombres-registro'  => ['ControladorAlumnos', 'guardarNombresRegistro'],
        '/alumnos/accesos/habilitar'         => ['ControladorPortalAlumno', 'accesosHabilitar'],
        '/alumnos/accesos/quitar'            => ['ControladorPortalAlumno', 'accesosQuitar'],
        '/alumnos/eliminar'                  => ['ControladorAlumnos', 'eliminarAlumno'],
        // Cursos
        '/cursos/anio/crear'              => ['ControladorCursos', 'anioCrear'],
        '/cursos/anio/activar'            => ['ControladorCursos', 'anioActivar'],
        '/cursos/anio/copiar'             => ['ControladorCursos', 'anioCopiar'],
        '/cursos/anio/respaldo'           => ['ControladorCursos', 'cierreRespaldo'],
        '/cursos/anio/cerrar'             => ['ControladorCursos', 'cierreConfirmar'],
        '/cursos/secciones/crear'         => ['ControladorCursos', 'crearSeccion'],
        '/cursos/secciones/editar'        => ['ControladorCursos', 'editarSeccionGuardar'],
        '/cursos/secciones/eliminar'      => ['ControladorCursos', 'eliminarSeccion'],
        '/cursos/asignaciones/crear'      => ['ControladorCursos', 'crearAsignacion'],
        '/cursos/asignaciones/eliminar'   => ['ControladorCursos', 'eliminarAsignacion'],
        // Registro y solicitudes
        '/registro'               => ['ControladorRegistro',   'guardar'],
        '/solicitudes/aprobar'    => ['ControladorSolicitudes','aprobar'],
        '/solicitudes/rechazar'   => ['ControladorSolicitudes','rechazar'],
    ],
];

// Verificar CSRF en todas las peticiones POST
if ($metodo === 'POST') {
    $tokenRecibido = $_POST['_csrf'] ?? '';
    $tokenSesion   = $_SESSION['csrf_token'] ?? '';
    if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
        http_response_code(403);
        exit('Verificación de seguridad fallida. Volvé atrás y reintentá la acción.');
    }
}

// Inyectar automáticamente en la salida HTML:
//  - el campo CSRF en todos los formularios POST
//  - las etiquetas PWA (manifest, theme-color, iconos, service worker) en el <head>
ob_start(function (string $buffer): string {
    // 1) CSRF en formularios
    if (!empty($_SESSION['csrf_token'])) {
        $token  = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES);
        $buffer = preg_replace_callback(
            '/(<form\b[^>]*\bmethod=["\']post["\'][^>]*>)/i',
            fn($m) => $m[1] . '<input type="hidden" name="_csrf" value="' . $token . '">',
            $buffer
        );
    }

    // 2) Etiquetas PWA justo antes de </head> (una sola vez, solo si hay <head>)
    if (stripos($buffer, '</head>') !== false) {
        $pwa = '<link rel="manifest" href="/manifest.webmanifest">'
             . '<meta name="theme-color" content="#2563eb">'
             . '<link rel="apple-touch-icon" href="/img/pwa/apple-touch-icon.png">'
             . '<meta name="apple-mobile-web-app-capable" content="yes">'
             . '<meta name="mobile-web-app-capable" content="yes">'
             . '<meta name="apple-mobile-web-app-status-bar-style" content="default">'
             . '<meta name="apple-mobile-web-app-title" content="GAPI">'
             . '<script>if("serviceWorker" in navigator){addEventListener("load",function(){navigator.serviceWorker.register("/sw.js").catch(function(){});});}</script>';
        $buffer = preg_replace('/<\/head>/i', $pwa . '</head>', $buffer, 1);
    }

    return $buffer;
});

if (isset($rutas[$metodo][$ruta])) {
    [$clase, $accion] = $rutas[$metodo][$ruta];
    $controlador = new $clase();
    $controlador->$accion();
} else {
    http_response_code(404);
    echo '404 — Página no encontrada.';
}
