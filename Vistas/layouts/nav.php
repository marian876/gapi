<?php
$uri            = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$permisosReales = $_SESSION['permisos'] ?? [];
$verComo        = $_SESSION['ver_como'] ?? null;
$esAdmin        = in_array('gestionar_roles', $permisosReales);
$permisos       = $verComo ? $verComo['permisos'] : $permisosReales;
$nombre         = $_SESSION['nombre']   ?? '';

$rolesParaVerComo = [];
if ($esAdmin && !$verComo) {
    try {
        $rolMod = new Rol();
        $rolesParaVerComo = $rolMod->listarActivosPublico();
    } catch (\Exception $e) {}
}
$apellido = $_SESSION['apellido'] ?? '';
$iniciales      = mb_strtoupper(mb_substr($nombre, 0, 1) . mb_substr($apellido, 0, 1)) ?: 'U';
$nombreCompleto = trim("$nombre $apellido");

$pendientesSolicitudes = 0;
if (in_array('aprobar_solicitudes', $permisos)) {
    try {
        $sol = new SolicitudCuenta();
        $pendientesSolicitudes = $sol->contarPendientesParaRevisor($_SESSION['rol_nivel']);
    } catch (Exception $e) { /* silencioso */ }
}

// Configuración del sistema (logo e ícono)
$sistemaLogo  = '';
$sistemaIcono = '';
try {
    $conf = new Configuracion();
    $sistemaLogo   = $conf->obtener('sistema_logo')   ?? '';
    $sistemaIcono  = $conf->obtener('sistema_icono')  ?? '';
    $sistemaNombre = $conf->obtener('sistema_nombre') ?? '';
} catch (\Exception $e) { /* tabla aún no existe */ }
?>
<aside class="sidebar" id="gapi-sidebar">

    <!-- Cabecera: logo + botón colapsar (arriba a la derecha) -->
    <div class="sidebar-head">
    <a href="/inicio" class="sidebar-logo">
        <?php if ($sistemaLogo): ?>
        <img src="<?= htmlspecialchars($sistemaLogo) ?>" alt="Logo"
             style="width:32px;height:32px;object-fit:contain;border-radius:6px;flex-shrink:0">
        <?php else: ?>
        <span class="sidebar-logo-icono">G</span>
        <?php endif; ?>
        <span class="sidebar-logo-texto"><?= htmlspecialchars($sistemaNombre ?: 'GAPI') ?></span>
    </a>
    <button class="btn-colapsar-sidebar" id="btn-colapsar-sidebar"
            onclick="toggleSidebar()" title="Comprimir / ampliar menú">
        <!-- Ícono tipo panel (☐ con línea vertical interior, como Canva) -->
        <svg width="15" height="15" fill="none" viewBox="0 0 20 20">
            <rect x="2" y="2" width="16" height="16" rx="3" stroke="currentColor" stroke-width="1.6"/>
            <line x1="7" y1="2" x2="7" y2="18" stroke="currentColor" stroke-width="1.6"/>
        </svg>
    </button>
    </div><!-- /sidebar-head -->

    <?php if ($verComo): ?>
    <div style="background:#fef3c7;border-bottom:1px solid #fbbf24;padding:.4rem .8rem;font-size:.72rem;color:#92400e;display:flex;align-items:center;gap:.5rem;flex-shrink:0">
        <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/></svg>
        <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">Viendo como <strong><?= htmlspecialchars($verComo['rol_nombre']) ?></strong><?= !empty($verComo['prof_nombre']) ? ' · ' . htmlspecialchars($verComo['prof_nombre']) : '' ?></span>
        <a href="/admin/ver-como/salir" style="margin-left:auto;color:#b45309;font-weight:600;text-decoration:none;white-space:nowrap;flex-shrink:0">✕ Salir</a>
    </div>
    <?php endif; ?>

    <nav class="sidebar-nav">

        <p class="sidebar-seccion-label">Principal</p>

        <a href="/inicio" class="sidebar-link <?= ($uri === '/inicio' || $uri === '/') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M3 12L12 3l9 9M5 10v9a1 1 0 001 1h4v-5h4v5h4a1 1 0 001-1v-9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Panel</span>
        </a>

        <?php
        $tieneColegio   = in_array('gestionar_cursos', $permisos);
        $tieneAnual     = in_array('gestionar_cursos', $permisos) || in_array('gestionar_materias', $permisos) || in_array('crear_materias', $permisos);
        $tieneProceso   = in_array('gestionar_cursos', $permisos) || in_array('acceder_proceso', $permisos);
        $tieneUsuarios  = in_array('gestionar_usuarios', $permisos) || in_array('aprobar_solicitudes', $permisos) || in_array('gestionar_roles', $permisos);
        $tieneSistema   = in_array('gestionar_roles', $permisos);
        $tieneConfig    = $tieneColegio || $tieneAnual || $tieneUsuarios || $tieneSistema;
        $tieneRegistro  = in_array('gestionar_cursos', $permisos);
        $registroActivo = str_starts_with($uri, '/registros');
        $colegioActivo  = str_starts_with($uri, '/bachilleratos') || str_starts_with($uri, '/colegio');
        // Anual = setup (el listado /asignaciones es setup; /asignaciones/ver es proceso)
        $anualActivo    = str_starts_with($uri, '/cursos') || str_starts_with($uri, '/materias')
                       || (str_starts_with($uri, '/alumnos') && !str_starts_with($uri, '/alumnos/buscar') && !str_starts_with($uri, '/alumnos/accesos'))
                       || ($uri === '/asignaciones' || rtrim($uri,'/') === '/asignaciones');
        // Proceso = trabajo diario (calificaciones, escalas)
        $procesoActivo  = str_starts_with($uri, '/planilla') || str_starts_with($uri, '/asignaciones/') || str_starts_with($uri, '/escalas');
        $usuariosActivo = str_starts_with($uri, '/usuarios') || str_starts_with($uri, '/solicitudes') || str_starts_with($uri, '/roles') || str_starts_with($uri, '/alumnos/accesos');
        $sistemaActivo  = str_starts_with($uri, '/sistema');
        ?>

        <?php if ($tieneProceso): ?>
        <a href="/alumnos/buscar" class="sidebar-link <?= str_starts_with($uri, '/alumnos/buscar') || str_starts_with($uri, '/alumnos/resumen') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="1.8"/></svg>
            <span>Alumnos</span>
        </a>
        <?php endif; ?>

        <?php if ($tieneProceso): ?>
        <p class="sidebar-seccion-label" style="margin-top:.75rem">Proceso</p>

        <a href="/planilla" class="sidebar-link <?= str_starts_with($uri, '/planilla') || str_starts_with($uri, '/asignaciones/ver') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="16" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span>Planilla</span>
        </a>

        <a href="/escalas" class="sidebar-link <?= str_starts_with($uri, '/escalas') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M3 3v18h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M7 16l4-4 4 4 4-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Escala</span>
        </a>

        <a href="/aplazados" class="sidebar-link <?= str_starts_with($uri, '/aplazados') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="12" y1="9" x2="12" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="12" y1="17" x2="12.01" y2="17" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
            <span>Aplazados</span>
        </a>

        <?php endif; ?>

        <?php if ($tieneRegistro || $tieneProceso): ?>
        <p class="sidebar-seccion-label" style="margin-top:.75rem">Registro</p>
        <a href="/registros/anotaciones" class="sidebar-link <?= str_starts_with($uri, '/registros/anotaciones') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="14 2 14 8 20 8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><line x1="16" y1="13" x2="8" y2="13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><line x1="12" y1="17" x2="8" y2="17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span>Anotaciones</span>
        </a>
        <?php if ($tieneProceso): ?>
        <a href="/registros/notificaciones" class="sidebar-link <?= str_starts_with($uri, '/registros/notificaciones') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M13.73 21a2 2 0 01-3.46 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Notificaciones</span>
        </a>
        <?php endif; ?>
        <?php if ($tieneRegistro): ?>
        <a href="/registros/datos" class="sidebar-link <?= str_starts_with($uri, '/registros/datos') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M16 2v4M8 2v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span>Fechas</span>
        </a>
        <a href="/registros/verificacion" class="sidebar-link <?= str_starts_with($uri, '/registros/verificacion') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Verificación</span>
        </a>
        <?php endif; ?>
        <a href="/registros/biblioteca" class="sidebar-link <?= str_starts_with($uri, '/registros/biblioteca') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>Biblioteca</span>
        </a>
        <a href="/adiversidad" class="sidebar-link <?= str_starts_with($uri, '/adiversidad') ? 'activo' : '' ?>">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>ADiversidad</span>
        </a>
        <?php endif; ?>

        <?php if ($tieneConfig): ?>
        <p class="sidebar-seccion-label" style="margin-top:.75rem">Configuración</p>
        <?php endif; ?>

        <?php if ($tieneColegio): ?>
        <details class="sidebar-grupo" <?= $colegioActivo ? 'open' : '' ?>>
            <summary class="sidebar-link">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><polyline points="9 22 9 12 15 12 15 22" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span>Colegio</span>
                <svg class="sidebar-chevron" width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="sidebar-grupo-items">
                <a href="/bachilleratos" class="sidebar-link <?= str_starts_with($uri, '/bachilleratos') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M22 10v6M2 10l10-5 10 5-10 5z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M6 12v5c3 3 9 3 12 0v-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Bachilleratos</span>
                </a>
                <a href="/colegio/datos" class="sidebar-link <?= str_starts_with($uri, '/colegio') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.8"/><path d="M12 8v4l3 3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span>Datos generales</span>
                </a>
            </div>
        </details>
        <?php endif; ?>

        <?php if ($tieneAnual): ?>
        <details class="sidebar-grupo" <?= $anualActivo ? 'open' : '' ?>>
            <summary class="sidebar-link">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M16 2v4M8 2v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>Anual</span>
                <svg class="sidebar-chevron" width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="sidebar-grupo-items">
                <?php if (in_array('gestionar_cursos', $permisos)): ?>
                <a href="/cursos" class="sidebar-link <?= str_starts_with($uri, '/cursos') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="14" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="3" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/><rect x="14" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="1.8"/></svg>
                    <span>Cursos y Secciones</span>
                </a>
                <?php endif; ?>
                <?php if (in_array('gestionar_materias', $permisos) || in_array('crear_materias', $permisos)): ?>
                <a href="/materias" class="sidebar-link <?= str_starts_with($uri, '/materias') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Materias</span>
                </a>
                <?php endif; ?>
                <?php if (in_array('gestionar_cursos', $permisos)): ?>
                <a href="/asignaciones" class="sidebar-link <?= ($uri === '/asignaciones') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Asignaciones</span>
                </a>
                <a href="/alumnos" class="sidebar-link <?= str_starts_with($uri, '/alumnos') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="1.8"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span>Alumnos</span>
                </a>
                <?php endif; ?>
            </div>
        </details>
        <?php endif; ?>

        <?php if ($tieneUsuarios): ?>
        <details class="sidebar-grupo" <?= $usuariosActivo ? 'open' : '' ?>>
            <summary class="sidebar-link">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="1.8"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>Usuarios</span>
                <?php if ($pendientesSolicitudes > 0): ?>
                <span class="nav-badge"><?= $pendientesSolicitudes ?></span>
                <?php endif; ?>
                <svg class="sidebar-chevron" width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="sidebar-grupo-items">
                <?php if (in_array('gestionar_usuarios', $permisos)): ?>
                <a href="/usuarios" class="sidebar-link <?= str_starts_with($uri, '/usuarios') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="1.8"/></svg>
                    <span>Usuarios</span>
                </a>
                <?php endif; ?>
                <?php if (in_array('aprobar_solicitudes', $permisos)): ?>
                <a href="/solicitudes" class="sidebar-link <?= str_starts_with($uri, '/solicitudes') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Solicitudes</span>
                    <?php if ($pendientesSolicitudes > 0): ?>
                    <span class="nav-badge"><?= $pendientesSolicitudes ?></span>
                    <?php endif; ?>
                </a>
                <a href="/alumnos/accesos" class="sidebar-link <?= str_starts_with($uri, '/alumnos/accesos') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Ingreso de alumnos</span>
                </a>
                <?php endif; ?>
                <?php if (in_array('gestionar_roles', $permisos)): ?>
                <a href="/roles" class="sidebar-link <?= str_starts_with($uri, '/roles') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>Roles y permisos</span>
                </a>
                <?php endif; ?>
            </div>
        </details>
        <?php endif; ?>

        <?php if ($tieneSistema): ?>
        <details class="sidebar-grupo" <?= $sistemaActivo ? 'open' : '' ?>>
            <summary class="sidebar-link">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z" stroke="currentColor" stroke-width="1.8"/></svg>
                <span>Sistema</span>
                <svg class="sidebar-chevron" width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </summary>
            <div class="sidebar-grupo-items">
                <a href="/sistema/datos" class="sidebar-link <?= str_starts_with($uri, '/sistema') ? 'activo' : '' ?>">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 21h8M12 17v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    <span>Datos del sistema</span>
                </a>
            </div>
        </details>
        <?php endif; ?>

    </nav>

    <div class="sidebar-footer">
        <div class="user-menu-wrap" id="user-menu-wrap">
            <!-- Dropdown: abre hacia arriba -->
            <div class="user-dropdown" id="user-dropdown" style="display:none;position:absolute;bottom:calc(100% + .4rem);left:0;right:0;background:#fff;border:1px solid var(--borde);border-radius:var(--radio-lg);box-shadow:var(--sombra-lg);padding:.3rem;z-index:400">
                <a href="/perfil" class="sidebar-link <?= str_starts_with($uri, '/perfil') ? 'activo' : '' ?>">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.8"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    Mi perfil
                </a>
                <?php if ($esAdmin && $rolesParaVerComo): ?>
                <details style="margin:0" onclick="event.stopPropagation()">
                    <summary class="sidebar-link" style="list-style:none;cursor:pointer">
                        <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/></svg>
                        Ver como
                        <svg class="sidebar-chevron" width="12" height="12" fill="none" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </summary>
                    <div style="padding-left:.6rem">
                        <?php foreach ($rolesParaVerComo as $r): ?>
                        <a href="/admin/ver-como?rol_id=<?= (int)$r['id'] ?>" class="sidebar-link" style="font-size:.8rem">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="1.8"/></svg>
                            <?= htmlspecialchars($r['nombre']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </details>
                <?php endif; ?>
                <hr style="border:none;border-top:1px solid var(--borde);margin:.2rem 0">
                <a href="/logout" class="sidebar-link" style="color:var(--peligro)">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Cerrar sesión
                </a>
            </div>
            <!-- Botón disparador -->
            <button type="button" onclick="toggleUserMenu(event)"
                    style="display:flex;align-items:center;gap:.55rem;width:100%;padding:.4rem .5rem;background:none;border:none;cursor:pointer;border-radius:8px;text-align:left"
                    onmouseover="this.style.background='var(--fondo)'" onmouseout="this.style.background='none'">
                <div class="sidebar-user-avatar" style="flex-shrink:0"><?= htmlspecialchars($iniciales) ?></div>
                <div style="display:flex;flex-direction:column;min-width:0;flex:1;overflow:hidden">
                    <span style="font-size:.8rem;font-weight:600;color:var(--texto);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($nombreCompleto) ?></span>
                    <span style="font-size:.71rem;color:var(--texto-3)"><?= htmlspecialchars($_SESSION['rol_nombre'] ?? '') ?></span>
                </div>
                <svg style="flex-shrink:0;opacity:.4" width="13" height="13" fill="none" viewBox="0 0 24 24"><path d="M6 15l6-6 6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
    </div>

</aside>

<script>
// ── Menú usuario ──────────────────────────────────────────────────────
function toggleUserMenu(e) {
    e.stopPropagation();
    var d = document.getElementById('user-dropdown');
    d.style.display = d.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function() {
    var d = document.getElementById('user-dropdown');
    if (d) d.style.display = 'none';
});

// Auto-cierra mensajes de éxito a los 3 segundos
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.alerta-exito, .flash-ok').forEach(function(el) {
        setTimeout(function() {
            el.style.opacity = '0';
            setTimeout(function() { el.style.display = 'none'; }, 370);
        }, 3000);
    });
});

// ── Sidebar colapsar ──────────────────────────────────────────────────
(function() {
    var sidebar   = document.getElementById('gapi-sidebar');
    var MINI_W    = 76; // px cuando está colapsado (Canva style: icono + label abajo)
    var naturalW  = 0;  // se mide al cargar

    function aplicarMini(mini) {
        if (mini) {
            document.body.classList.add('sidebar-mini');
            sidebar.style.width = MINI_W + 'px';
        } else {
            document.body.classList.remove('sidebar-mini');
            sidebar.style.width = naturalW + 'px';
        }
    }

    window.toggleSidebar = function() {
        var esMini = document.body.classList.contains('sidebar-mini');
        aplicarMini(!esMini);
        localStorage.setItem('gapi_sidebar_mini', !esMini ? '1' : '0');
    };

    // Medir ancho natural y restaurar estado guardado
    window.addEventListener('DOMContentLoaded', function() {
        // Medir el ancho natural (sin la clase mini)
        sidebar.style.width = '';
        naturalW = sidebar.scrollWidth;

        // Fijar ese ancho para que la transición funcione
        sidebar.style.width = naturalW + 'px';

        // Restaurar estado guardado
        if (localStorage.getItem('gapi_sidebar_mini') === '1') {
            // Sin transición para la restauración inicial
            sidebar.style.transition = 'none';
            aplicarMini(true);
            requestAnimationFrame(function() {
                sidebar.style.transition = '';
            });
        }
    });
})();
</script>

<?php if ($sistemaIcono): ?>
<?php
$extIcono  = strtolower(pathinfo($sistemaIcono, PATHINFO_EXTENSION));
$mimeIcono = match($extIcono) {
    'svg'  => 'image/svg+xml',
    'png'  => 'image/png',
    'webp' => 'image/webp',
    default => 'image/x-icon',
};
?>
<script>
(function(){
    var link = document.querySelector("link[rel~='icon']");
    if (!link) { link = document.createElement('link'); document.head.appendChild(link); }
    link.rel  = 'icon';
    link.type = '<?= $mimeIcono ?>';
    link.href = '<?= htmlspecialchars($sistemaIcono) ?>?v=<?= time() ?>';
})();
</script>
<?php endif; ?>
<script>window._csrf = '<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES) ?>';</script>
