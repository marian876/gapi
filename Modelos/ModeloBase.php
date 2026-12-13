<?php
/**
 * Clase base para todos los Modelos.
 *
 * Centraliza la verificación de permisos que cada Controlador debe llamar
 * antes de leer o escribir un registro. Hoy con un solo usuario el check
 * es trivial, pero el mecanismo está armado para cuando se sume M5
 * (multiusuario con aislamiento por profesor/rol).
 */
abstract class ModeloBase
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::conexion();
    }

    /**
     * Verifica que el usuario en sesión tenga permiso sobre el registro.
     * En Fase 0 (un solo usuario) basta con estar autenticado.
     * En M5 se expande con: rol del usuario, materia_curso_id del registro,
     * y tabla de permisos. La firma NO cambia — solo la implementación interna.
     *
     * @throws RuntimeException si no hay sesión activa.
     */
    protected function verificarPermiso(?int $propietarioId = null): void
    {
        if (empty($_SESSION['profesor_id'])) {
            throw new RuntimeException('Acceso denegado: sesión no iniciada.');
        }
        // M5 ampliará esto: verificar que $_SESSION['profesor_id'] == $propietarioId
        // o que el rol del usuario tenga acceso al recurso solicitado.
    }

    /**
     * Shortcut para que los Controladores llamen la verificación sin
     * acceder directamente a $_SESSION.
     */
    public function chequearAcceso(?int $propietarioId = null): void
    {
        $this->verificarPermiso($propietarioId);
    }
}
