-- GAPI — Ingreso de alumnos: qué cuenta de EduMeg puede ver los puntajes de cada correo.
-- Se puede ejecutar más de una vez. No modifica ninguna tabla existente.

CREATE TABLE IF NOT EXISTS `alumnos_acceso` (
    `correo`         VARCHAR(255) NOT NULL PRIMARY KEY,
    `edumeg_id`      INT UNSIGNED NOT NULL,
    `nombre_edumeg`  VARCHAR(200) NOT NULL DEFAULT '',
    `habilitado`     TINYINT(1)   NOT NULL DEFAULT 0,
    `habilitado_por` INT UNSIGNED NULL,
    `primer_ingreso` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
