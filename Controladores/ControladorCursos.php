<?php

class ControladorCursos extends ControladorBase
{
    private AnioAcademico $modeloAnio;
    private Grado         $modeloGrado;
    private Curso         $modeloCurso;
    private Materia       $modeloMateria;
    private Profesor      $modeloProfesor;
    private Bachillerato  $modeloBachillerato;

    public function __construct()
    {
        $this->modeloAnio          = new AnioAcademico();
        $this->modeloGrado         = new Grado();
        $this->modeloCurso         = new Curso();
        $this->modeloMateria       = new Materia();
        $this->modeloProfesor      = new Profesor();
        $this->modeloBachillerato  = new Bachillerato();
    }

    // ── Página principal ─────────────────────────────────────

    public function lista(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        [$anios, $anioActivo, $anioId, $anioSeleccionado] = $this->seleccionarAnio($this->modeloAnio);

        $estructura    = $anioId ? $this->modeloCurso->listarPorAnio($anioId) : [];
        $grados        = $this->modeloGrado->listarTodos();
        $especialidades = $this->modeloBachillerato->listarActivosPublico();
        $flash         = $this->getFlash();

        require __DIR__ . '/../Vistas/cursos/index.php';
    }

    // ── Formulario: nueva sección (página separada, sin modal) ──

    public function nuevaSeccionForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $gradoId = (int) ($_GET['grado_id'] ?? 0);
        $anioId  = (int) ($_GET['anio_id']  ?? 0);

        $grado = $this->modeloGrado->buscarPorId($gradoId);
        $anio  = $this->modeloAnio->buscarPorId($anioId);

        if (!$grado || !$anio) {
            $this->flash('error', 'Datos inválidos.');
            $this->redirigir('/cursos');
        }

        $bachilleratos = $this->modeloBachillerato->listarActivosPublico();
        $flash         = $this->getFlash();

        require __DIR__ . '/../Vistas/cursos/nueva-seccion.php';
    }

    // ── Detalle de una sección ───────────────────────────────

    public function ver(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id    = (int) ($_GET['id'] ?? 0);
        $curso = $this->modeloCurso->buscarPorId($id);
        if (!$curso) {
            $this->flash('error', 'Sección no encontrada.');
            $this->redirigir('/cursos');
        }

        $asignaciones = $this->modeloCurso->obtenerAsignaciones($id);

        // Para EM: mostrar materias generales (sin especialidad) + las de la especialidad del curso
        $todasMaterias = $this->modeloMateria->listarTodas();
        $espId = (int) ($curso['especialidad_id'] ?? 0);
        $materias = array_filter($todasMaterias, function ($m) use ($espId) {
            $mEsp = (int) ($m['especialidad_id'] ?? 0);
            if ($espId === 0) {
                // Sección sin especialidad (EEB): solo materias generales
                return $mEsp === 0;
            }
            // Sección EM: generales + las de esta especialidad
            return $mEsp === 0 || $mEsp === $espId;
        });

        $profesores = $this->modeloProfesor->listarTodos();
        $flash      = $this->getFlash();

        require __DIR__ . '/../Vistas/cursos/ver.php';
    }

    // ── Años académicos ──────────────────────────────────────

    public function anioNuevaForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/cursos/nuevo-anio.php';
    }

    public function anioCopiarForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');
        $anioId = (int) ($_GET['anio_id'] ?? 0);
        $anios  = $this->modeloAnio->listarTodos();
        $flash  = $this->getFlash();
        require __DIR__ . '/../Vistas/cursos/copiar-anio.php';
    }

    public function anioCrear(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $anio = (int) ($_POST['anio'] ?? 0);
        if ($anio < 2000 || $anio > 2100) {
            $this->flash('error', 'Año inválido.');
            $this->redirigir('/cursos');
        }
        try {
            $this->modeloAnio->crear($anio);
            $this->flash('exito', "Año $anio creado correctamente.");
        } catch (\Exception $e) {
            $this->flash('error', 'Ese año ya existe.');
        }
        $this->redirigir('/cursos');
    }

    public function anioActivar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id = (int) ($_POST['id'] ?? 0);
        $this->modeloAnio->activar($id);
        $this->flash('exito', 'Año activo actualizado.');
        $this->redirigir('/cursos');
    }

    public function anioCopiar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $origenId  = (int) ($_POST['origen_id']  ?? 0);
        $destinoId = (int) ($_POST['destino_id'] ?? 0);
        $conAsig   = !empty($_POST['con_asignaciones']);

        if (!$origenId || !$destinoId || $origenId === $destinoId) {
            $this->flash('error', 'Seleccioná años distintos de origen y destino.');
            $this->redirigir('/cursos');
        }
        try {
            $copiados = $this->modeloAnio->copiarDesde($origenId, $destinoId, $conAsig);
            $this->flash('exito', "Se copiaron $copiados secciones al año de destino.");
        } catch (\Exception $e) {
            $this->flash('error', 'Error al copiar: ' . $e->getMessage());
        }
        $this->redirigir('/cursos?anio_id=' . $destinoId);
    }

    // ── Cierre del año (ver Modelos/CierreAnio.php) ─────────

    private function requireAdminCierre(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');
        if (!$this->esAdmin()) {
            http_response_code(403);
            require __DIR__ . '/../Vistas/errores/403.php';
            exit;
        }
    }

    /** Respaldo listo para descargar, y si esta sesión ya lo descargó entero. */
    private function estadoRespaldo(int $anio): array
    {
        $archivo = CierreAnio::archivoRespaldo($anio);
        if (!is_file($archivo)) return [null, false];
        $info = ['tamano' => filesize($archivo), 'fecha' => date('d/m/Y H:i', filemtime($archivo))];
        $descargado = ($_SESSION['cierre_descargado'] ?? null) === basename($archivo) . '@' . filemtime($archivo);
        return [$info, $descargado];
    }

    public function cierreForm(): void
    {
        $this->requireAdminCierre();
        $modelo = new CierreAnio();
        try {
            $plan = $modelo->plan();
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir('/cursos');
        }
        [$respaldo, $descargado] = $this->estadoRespaldo($plan['anio']);
        $flash = $this->getFlash();
        require __DIR__ . '/../Vistas/cursos/cierre-anio.php';
    }

    public function cierreRespaldo(): void
    {
        $this->requireAdminCierre();
        try {
            (new CierreAnio())->armarRespaldo();
            unset($_SESSION['cierre_descargado']);
            $this->flash('exito', 'Respaldo listo. Descargalo a tu computadora.');
        } catch (\Throwable $e) {
            error_log('cierreRespaldo: ' . $e->getMessage());
            $this->flash('error', 'No se pudo armar el respaldo: ' . $e->getMessage());
        }
        $this->redirigir('/cursos/anio/cerrar');
    }

    public function cierreDescargar(): void
    {
        $this->requireAdminCierre();
        $activo = (new CierreAnio())->anioActivo();
        $archivo = $activo ? CierreAnio::archivoRespaldo($activo['anio']) : '';
        if (!$activo || !is_file($archivo)) {
            $this->flash('error', 'Todavía no hay respaldo.');
            $this->redirigir('/cursos/anio/cerrar');
        }
        // Se marca al empezar: algunos servidores cortan o almacenan la respuesta y nunca se sabe
        // si llegó entera. Antes de cerrar, la administradora confirma que guardó el archivo.
        $_SESSION['cierre_descargado'] = basename($archivo) . '@' . filemtime($archivo);
        session_write_close();
        @set_time_limit(0);
        while (ob_get_level() > 0) ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="gapi-respaldo-' . $activo['anio'] . '.zip"');
        header('Content-Length: ' . filesize($archivo));
        header('Cache-Control: no-store');
        $fh = fopen($archivo, 'rb');
        while (!feof($fh) && !connection_aborted()) { echo fread($fh, 1 << 20); flush(); }
        fclose($fh);
        exit;
    }

    public function cierreConfirmar(): void
    {
        $this->requireAdminCierre();
        $modelo = new CierreAnio();
        $activo = $modelo->anioActivo();
        [, $descargado] = $activo ? $this->estadoRespaldo($activo['anio']) : [null, false];
        if (!$descargado) {
            $this->flash('error', 'Primero armá y descargá el respaldo.');
            $this->redirigir('/cursos/anio/cerrar');
        }
        if (empty($_POST['respaldo_guardado'])) {
            $this->flash('error', 'Confirmá que guardaste el respaldo en tu computadora.');
            $this->redirigir('/cursos/anio/cerrar');
        }
        try {
            $r = $modelo->cerrar((int)($_POST['confirmacion'] ?? 0));
        } catch (RuntimeException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirigir('/cursos/anio/cerrar');
        }
        unset($_SESSION['cierre_descargado']);
        $this->flash('exito', "Empezó {$r['nuevo']}: {$r['pasaron']} alumnos pasaron de grado y {$r['egresaron']} egresaron."
            . ($r['sinDestino'] ? " {$r['sinDestino']} no pasaron porque su curso no tiene grado siguiente con la misma sección." : '')
            . " {$r['anio']} queda como historial.");
        $this->redirigir('/cursos');
    }

    // ── Cursos (secciones) ───────────────────────────────────

    public function editarSeccionForm(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_GET['id']      ?? 0);
        $anioId = (int) ($_GET['anio_id'] ?? 0);
        $curso  = $this->modeloCurso->buscarPorId($id);

        if (!$curso) {
            $this->flash('error', 'Sección no encontrada.');
            $this->redirigir('/cursos');
        }

        $bachilleratos = $this->modeloBachillerato->listarActivosPublico();
        $flash         = $this->getFlash();

        require __DIR__ . '/../Vistas/cursos/editar-seccion.php';
    }

    public function editarSeccionGuardar(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id             = (int) ($_POST['id']              ?? 0);
        $anioId         = (int) ($_POST['anio_id']         ?? 0);
        $seccion        = strtoupper(trim($_POST['seccion'] ?? ''));
        $especialidadId = (int) ($_POST['especialidad_id'] ?? 0) ?: null;

        if (!$id || $seccion === '') {
            $this->flash('error', 'La letra de sección es obligatoria.');
            $this->redirigir('/cursos/secciones/editar?id=' . $id . '&anio_id=' . $anioId);
        }

        $curso = $this->modeloCurso->buscarPorId($id);
        if (!$curso) {
            $this->flash('error', 'Sección no encontrada.');
            $this->redirigir('/cursos');
        }

        if ($curso['grado_ciclo'] === 'Educación Media' && !$especialidadId) {
            $this->flash('error', 'Debés seleccionar un bachillerato para Educación Media.');
            $this->redirigir('/cursos/secciones/editar?id=' . $id . '&anio_id=' . $anioId);
        }

        // Validar duplicado excluyendo el propio registro
        if ($this->modeloCurso->existeSeccion((int)$curso['anio_academico_id'], (int)$curso['grado_id'], $especialidadId, $seccion, $id)) {
            $this->flash('error', 'Ya existe la sección "' . $seccion . '" para ese grado y bachillerato en este año.');
            $this->redirigir('/cursos/secciones/editar?id=' . $id . '&anio_id=' . $anioId);
        }

        try {
            $this->modeloCurso->actualizar($id, [
                'seccion'        => $seccion,
                'especialidad_id' => $especialidadId,
            ]);
            $this->flash('exito', 'Sección actualizada correctamente.');
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->flash('error', 'Esa sección ya existe para este grado y año.');
            } else {
                $this->flash('error', 'Error: ' . $e->getMessage());
            }
            $this->redirigir('/cursos/secciones/editar?id=' . $id . '&anio_id=' . $anioId);
        }
        $this->redirigir('/cursos?anio_id=' . $anioId);
    }

    public function crearSeccion(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $gradoId       = (int) ($_POST['grado_id']          ?? 0);
        $anioId        = (int) ($_POST['anio_academico_id'] ?? 0);
        $seccion       = strtoupper(trim($_POST['seccion']   ?? ''));
        $especialidadId = (int) ($_POST['especialidad_id']  ?? 0) ?: null;

        if (!$gradoId || !$anioId || $seccion === '') {
            $this->flash('error', 'Completá todos los campos.');
            $this->redirigir('/cursos?anio_id=' . $anioId);
        }

        $grado = $this->modeloGrado->buscarPorId($gradoId);
        if (!$grado) {
            $this->flash('error', 'Grado no encontrado.');
            $this->redirigir('/cursos?anio_id=' . $anioId);
        }

        // Especialidad obligatoria para EM
        if ($grado['ciclo'] === 'Educación Media' && !$especialidadId) {
            $this->flash('error', 'Debés seleccionar una especialidad para Educación Media.');
            $this->redirigir('/cursos?anio_id=' . $anioId);
        }

        // Validar duplicado antes de insertar
        if ($this->modeloCurso->existeSeccion($anioId, $gradoId, $especialidadId, $seccion)) {
            $this->flash('error', 'Ya existe la sección "' . $seccion . '" para ese grado y bachillerato en este año.');
            $this->redirigir('/cursos?anio_id=' . $anioId);
        }

        $especialidadSufijo = '';
        if ($especialidadId) {
            $esp = $this->modeloBachillerato->buscarPorId($especialidadId);
            $especialidadSufijo = $esp ? $esp['nombre'] : '';
        }

        try {
            $this->modeloCurso->crear([
                'grado_nombre'       => $grado['nombre'],
                'ciclo'              => $grado['ciclo'],
                'grado_id'           => $gradoId,
                'anio_academico_id'  => $anioId,
                'especialidad_id'    => $especialidadId,
                'especialidad_sufijo'=> $especialidadSufijo,
                'seccion'            => $seccion,
            ]);
            $label = $grado['nombre'] . ($especialidadSufijo ? " – $especialidadSufijo" : '') . " $seccion";
            $this->flash('exito', "Sección $label creada.");
        } catch (\PDOException $e) {
            // Código 23000 = duplicate / constraint violation → sección ya existe
            if ($e->getCode() === '23000') {
                $this->flash('error', 'Esa sección ya existe para este grado y año.');
            } else {
                // Error de estructura de base de datos (columna faltante, tabla inexistente, etc.)
                $this->flash('error', 'Error de base de datos: ' . $e->getMessage() . ' — Verificá que el SQL de actualización se haya ejecutado correctamente en phpMyAdmin.');
            }
        } catch (\Exception $e) {
            $this->flash('error', 'Error inesperado: ' . $e->getMessage());
        }
        $this->redirigir('/cursos?anio_id=' . $anioId);
    }

    public function eliminarSeccion(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id     = (int) ($_POST['id']      ?? 0);
        $anioId = (int) ($_POST['anio_id'] ?? 0);
        $this->modeloCurso->eliminar($id);
        $this->flash('exito', 'Sección eliminada.');
        $this->redirigir('/cursos?anio_id=' . $anioId);
    }

    // ── Asignaciones materia → docente ───────────────────────

    public function crearAsignacion(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $cursoId    = (int) ($_POST['curso_id']    ?? 0);
        $materiaId  = (int) ($_POST['materia_id']  ?? 0);
        $profesorId = (int) ($_POST['profesor_id'] ?? 0);

        if (!$cursoId || !$materiaId || !$profesorId) {
            $this->flash('error', 'Seleccioná materia y docente.');
            $this->redirigir('/cursos/ver?id=' . $cursoId);
        }
        try {
            $this->modeloCurso->crearAsignacion($cursoId, $materiaId, $profesorId);
            $this->flash('exito', 'Asignación guardada.');
        } catch (\Exception $e) {
            $this->flash('error', 'Esa materia ya está asignada en esta sección.');
        }
        $this->redirigir('/cursos/ver?id=' . $cursoId);
    }

    public function eliminarAsignacion(): void
    {
        $this->requireAuth();
        $this->requirePermiso('gestionar_cursos');

        $id      = (int) ($_POST['id']       ?? 0);
        $cursoId = (int) ($_POST['curso_id'] ?? 0);
        $this->modeloCurso->eliminarAsignacion($id);
        $this->flash('exito', 'Asignación eliminada.');
        $this->redirigir('/cursos/ver?id=' . $cursoId);
    }
}
