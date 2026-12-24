<?php

abstract class ControladorBase
{
    protected function requireAuth(): void
    {
        if (empty($_SESSION['profesor_id'])) {
            $this->redirigir('/login');
        }
        $this->actualizarSesion();
    }

    /**
     * Una vez por pedido: si la cuenta fue desactivada, cierra la sesión; si cambió el rol
     * o sus permisos, los aplica sin esperar a que la persona vuelva a ingresar.
     */
    private function actualizarSesion(): void
    {
        static $hecho = false;
        if ($hecho) return;
        $hecho = true;

        $stmt = Database::conexion()->prepare(
            'SELECT p.activo, p.rol_id, r.nombre AS rol_nombre, r.nivel_jerarquia
             FROM profesores p JOIN roles r ON r.id = p.rol_id WHERE p.id = ?'
        );
        $stmt->execute([(int)$_SESSION['profesor_id']]);
        $cuenta = $stmt->fetch();
        if (!$cuenta || !(int)$cuenta['activo']) {
            $_SESSION = [];
            session_regenerate_id(true);
            $this->redirigir('/login');
        }
        $_SESSION['rol_id']     = $cuenta['rol_id'];
        $_SESSION['rol_nombre'] = $cuenta['rol_nombre'];
        $_SESSION['rol_nivel']  = $cuenta['nivel_jerarquia'];
        $_SESSION['permisos']   = (new Rol())->clavesPermisoPorRolId((int)$cuenta['rol_id']);
    }

    protected function requirePermiso(string $clave): void
    {
        $this->requireAuth();
        if (!in_array($clave, $_SESSION['permisos'] ?? [], true)) {
            http_response_code(403);
            require __DIR__ . '/../Vistas/errores/403.php';
            exit;
        }
    }

    protected function tienePermiso(string $clave): bool
    {
        return in_array($clave, $_SESSION['permisos'] ?? [], true);
    }

    protected function requireCualquiera(string ...$claves): void
    {
        $this->requireAuth();
        foreach ($claves as $c) {
            if ($this->tienePermiso($c)) return;
        }
        http_response_code(403);
        require __DIR__ . '/../Vistas/errores/403.php';
        exit;
    }

    protected function puedeGestionarRolNivel(int $nivelDestino): bool
    {
        $miNivel = $_SESSION['rol_nivel'] ?? 99;
        return $miNivel < $nivelDestino;
    }

    /**
     * Es administrador con control total (permiso gestionar_cursos y NO está
     * impersonando a un docente con "ver como").
     */
    protected function esAdmin(): bool
    {
        return $this->tienePermiso('gestionar_cursos') && !isset($_SESSION['ver_como']);
    }

    /**
     * ID de profesor efectivo: el impersonado si hay "ver como", si no el de la sesión.
     */
    protected function profesorIdEfectivo(): int
    {
        return (int)($_SESSION['ver_como']['profesor_id'] ?? $_SESSION['profesor_id'] ?? 0);
    }

    /**
     * ¿El usuario actual puede acceder a esta asignación (materia_curso)?
     * Los admin acceden a todo; los docentes solo a las suyas.
     */
    protected function puedeAccederCurso(int $mcId): bool
    {
        if ($this->esAdmin()) return true;
        if ($mcId <= 0) return false;
        $pid = $this->profesorIdEfectivo();
        if ($pid <= 0) return false;
        $stmt = Database::conexion()->prepare(
            'SELECT 1 FROM materia_curso WHERE id = ? AND profesor_id = ?'
        );
        $stmt->execute([$mcId, $pid]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * ¿El usuario actual es dueño de la asignación a la que pertenece esta etapa?
     */
    protected function puedeAccederEtapa(int $etapaId): bool
    {
        if ($this->esAdmin()) return true;
        if ($etapaId <= 0) return false;
        $pid = $this->profesorIdEfectivo();
        if ($pid <= 0) return false;
        $stmt = Database::conexion()->prepare(
            'SELECT 1 FROM etapas e
             JOIN materia_curso mc ON mc.id = e.materia_curso_id
             WHERE e.id = ? AND mc.profesor_id = ?'
        );
        $stmt->execute([$etapaId, $pid]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * ¿El usuario actual es dueño de la asignación a la que pertenece esta tarea?
     */
    protected function puedeAccederTarea(int $tareaId): bool
    {
        if ($this->esAdmin()) return true;
        if ($tareaId <= 0) return false;
        $pid = $this->profesorIdEfectivo();
        if ($pid <= 0) return false;
        $stmt = Database::conexion()->prepare(
            'SELECT 1 FROM tareas t
             JOIN etapas e           ON e.id  = t.etapa_id
             JOIN materia_curso mc   ON mc.id = e.materia_curso_id
             WHERE t.id = ? AND mc.profesor_id = ?'
        );
        $stmt->execute([$tareaId, $pid]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Ids de registros de Atención a la Diversidad que puede ver el usuario actual; null = todos (admin).
     * Un docente ve los de alumnos de sus cursos. Los registros sin alumno vinculado se
     * reconocen por grado y letra de sección (1-3 = Nivel Medio, 7-9 = Tercer Ciclo).
     */
    protected function adiversidadPermitidos(): ?array
    {
        if ($this->esAdmin()) return null;
        $consulta = fn(string $vinculado, string $sinVincular) => "
            SELECT DISTINCT ar.id
            FROM adiversidad_registros ar
            JOIN cursos c         ON c.anio_academico_id = ar.anio_academico_id
            JOIN materia_curso mc ON mc.curso_id = c.id AND mc.profesor_id = ?
            LEFT JOIN grados g    ON g.id = c.grado_id
            WHERE $vinculado ($sinVincular
                  g.orden = IF(ar.grado <= 3, ar.grado + 9, ar.grado)
                  AND UPPER(LEFT(c.seccion, 1)) = UPPER(LEFT(ar.seccion, 1)))";
        $db  = Database::conexion();
        $pid = $this->profesorIdEfectivo();
        try {
            $stmt = $db->prepare($consulta(
                'EXISTS (SELECT 1 FROM alumnos al WHERE al.id = ar.alumno_id AND al.curso_id = c.id) OR',
                'ar.alumno_id IS NULL AND'
            ));
            $stmt->execute([$pid]);
        } catch (PDOException $e) {
            // Columna alumno_id todavía no existe; migración pendiente
            $stmt = $db->prepare($consulta('', ''));
            $stmt->execute([$pid]);
        }
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    protected function puedeAccederADiversidad(int $registroId): bool
    {
        $ids = $this->adiversidadPermitidos();
        return $ids === null || in_array($registroId, $ids, true);
    }

    /** ¿La etapa pertenece a esta asignación? (0 = sin etapa, se acepta) */
    protected function etapaEnCurso(int $etapaId, int $mcId): bool
    {
        if ($etapaId <= 0) return true;
        $stmt = Database::conexion()->prepare(
            'SELECT 1 FROM etapas WHERE id = ? AND materia_curso_id = ?'
        );
        $stmt->execute([$etapaId, $mcId]);
        return (bool)$stmt->fetchColumn();
    }

    protected function redirigir(string $ruta): void
    {
        header('Location: ' . $ruta);
        exit;
    }

    protected function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    protected function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    protected function anioActivoId(): int
    {
        $row = Database::conexion()->query('SELECT id FROM anios_academicos WHERE activo = 1 LIMIT 1')->fetch();
        return (int)($row['id'] ?? 0);
    }

    /**
     * Selector de año académico (patrón compartido por Planilla, Cursos y Registro):
     * usa ?anio_id de la URL, si no el año activo, si no el primero de la lista.
     * Devuelve [$anios, $anioActivo, $anioId, $anioSeleccionado].
     */
    protected function seleccionarAnio(?AnioAcademico $modelo = null): array
    {
        $modelo     ??= new AnioAcademico();
        $anios      = $modelo->listarTodos();
        $anioActivo = $modelo->obtenerActivo();
        $anioId     = (int)($_GET['anio_id'] ?? $anioActivo['id'] ?? 0);

        $anioSeleccionado = null;
        foreach ($anios as $a) {
            if ((int)$a['id'] === $anioId) { $anioSeleccionado = $a; break; }
        }
        if (!$anioSeleccionado && !empty($anios)) {
            $anioSeleccionado = $anios[0];
            $anioId           = (int)$anios[0]['id'];
        }
        return [$anios, $anioActivo, $anioId, $anioSeleccionado];
    }

    protected function jsonRespuesta(bool $ok, array $extra = []): never
    {
        header('Content-Type: application/json');
        echo json_encode(array_merge(['ok' => $ok], $extra));
        exit;
    }
}
