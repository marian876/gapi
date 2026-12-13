<?php

abstract class ControladorBase
{
    protected function requireAuth(): void
    {
        if (empty($_SESSION['profesor_id'])) {
            $this->redirigir('/login');
        }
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
