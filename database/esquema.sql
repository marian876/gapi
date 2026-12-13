-- GAPI — Esquema completo (Fase 0 ampliada)
-- Ejecutar en la BD de pruebas Y en la de producción por separado.
-- Si ya ejecutaste una versión anterior, usá database/migracion_roles.sql

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ─────────────────────────────────────────────
-- 1. roles
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `roles` (
    `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`          VARCHAR(100) NOT NULL UNIQUE,
    `descripcion`     VARCHAR(255),
    `nivel_jerarquia` TINYINT UNSIGNED NOT NULL
        COMMENT '1=máximo (admin). Cada creador solo puede crear roles de nivel mayor al suyo.',
    `activo`          TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 2. permisos
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `permisos` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clave`       VARCHAR(100) NOT NULL UNIQUE,
    `descripcion` VARCHAR(255) NOT NULL,
    `modulo`      VARCHAR(50)  NOT NULL DEFAULT 'general'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 3. rol_permisos
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `rol_permisos` (
    `rol_id`     INT UNSIGNED NOT NULL,
    `permiso_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`rol_id`, `permiso_id`),
    CONSTRAINT `fk_rp_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles`   (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 4. profesores
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `profesores` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`        VARCHAR(100) NOT NULL,
    `apellido`      VARCHAR(100) NOT NULL,
    `email`         VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `rol_id`        INT UNSIGNED NOT NULL,
    `activo`        TINYINT(1)   NOT NULL DEFAULT 1,
    `creado_en`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_profesores_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 5. cursos
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `cursos` (
    `id`     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `ciclo`  VARCHAR(50)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 6. materias
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `materias` (
    `id`                           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`                       VARCHAR(150) NOT NULL,
    `ciclo`                        VARCHAR(50)  NOT NULL,
    `profesor_id`                  INT UNSIGNED,
    `porcentaje_umbral_aprobacion` DECIMAL(5,2) NOT NULL DEFAULT 70.00
        COMMENT '60 para EEB1/EEB2, 70 para EEB3/Media — configurable',
    CONSTRAINT `fk_materias_profesor` FOREIGN KEY (`profesor_id`) REFERENCES `profesores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 7. materia_curso
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `materia_curso` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `materia_id`  INT UNSIGNED NOT NULL,
    `curso_id`    INT UNSIGNED NOT NULL,
    `profesor_id` INT UNSIGNED NOT NULL,
    UNIQUE KEY `uk_materia_curso` (`materia_id`, `curso_id`),
    CONSTRAINT `fk_mc_materia`  FOREIGN KEY (`materia_id`)  REFERENCES `materias`  (`id`),
    CONSTRAINT `fk_mc_curso`    FOREIGN KEY (`curso_id`)    REFERENCES `cursos`    (`id`),
    CONSTRAINT `fk_mc_profesor` FOREIGN KEY (`profesor_id`) REFERENCES `profesores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 8. alumnos
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `alumnos` (
    `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre_completo` VARCHAR(200) NOT NULL,
    `curso_id`        INT UNSIGNED NOT NULL,
    `email`           VARCHAR(255),
    CONSTRAINT `fk_alumnos_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 9. etapas
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `etapas` (
    `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `materia_curso_id` INT UNSIGNED NOT NULL,
    `nombre`           VARCHAR(100) NOT NULL,
    `orden`            TINYINT UNSIGNED NOT NULL,
    `fecha_inicio`     DATE,
    `fecha_fin`        DATE,
    CONSTRAINT `fk_etapas_mc` FOREIGN KEY (`materia_curso_id`) REFERENCES `materia_curso` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 10. tareas
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tareas` (
    `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `etapa_id`         INT UNSIGNED NOT NULL,
    `nombre`           VARCHAR(255) NOT NULL,
    `categoria`        ENUM('CP','CI','CD') NOT NULL,
    `puntaje_maximo`   DECIMAL(8,2) NOT NULL,
    `fecha_entrega`    DATE,
    `origen`           ENUM('manual','teams') NOT NULL DEFAULT 'manual',
    `tarea_externa_id` VARCHAR(255),
    CONSTRAINT `fk_tareas_etapa` FOREIGN KEY (`etapa_id`) REFERENCES `etapas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 11. calificaciones
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `calificaciones` (
    `id`                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tarea_id`            INT UNSIGNED NOT NULL,
    `alumno_id`           INT UNSIGNED NOT NULL,
    `puntos_obtenidos`    DECIMAL(8,2),
    `estado_entrega`      ENUM('Entregado','No entregado','Visto','Devuelta','Entregado de nuevo','Entregado con retraso','Revisión de necesidades'),
    `comentarios`         TEXT,
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_calificacion` (`tarea_id`, `alumno_id`),
    CONSTRAINT `fk_calif_tarea`  FOREIGN KEY (`tarea_id`)  REFERENCES `tareas`  (`id`),
    CONSTRAINT `fk_calif_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 12. resultado_etapa
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `resultado_etapa` (
    `alumno_id`              INT UNSIGNED NOT NULL,
    `etapa_id`               INT UNSIGNED NOT NULL,
    `cp_obtenido`            DECIMAL(8,2) NOT NULL DEFAULT 0,
    `ci_obtenido`            DECIMAL(8,2) NOT NULL DEFAULT 0,
    `cd_obtenido`            DECIMAL(8,2) NOT NULL DEFAULT 0,
    `puntaje_total`          DECIMAL(8,2) NOT NULL DEFAULT 0,
    `nota`                   TINYINT UNSIGNED,
    `responsabilidad`        ENUM('I','A','B','MB','E'),
    `responsabilidad_origen` ENUM('sugerido','manual') NOT NULL DEFAULT 'manual',
    `integracion`            ENUM('I','A','B','MB','E'),
    `integracion_origen`     ENUM('sugerido','manual') NOT NULL DEFAULT 'manual',
    PRIMARY KEY (`alumno_id`, `etapa_id`),
    CONSTRAINT `fk_re_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`),
    CONSTRAINT `fk_re_etapa`  FOREIGN KEY (`etapa_id`)  REFERENCES `etapas`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────────
-- 13. resultado_final
-- ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `resultado_final` (
    `alumno_id`         INT UNSIGNED NOT NULL,
    `materia_curso_id`  INT UNSIGNED NOT NULL,
    `anio`              YEAR        NOT NULL,
    `suma_calific`      DECIMAL(5,2),
    `nota_final`        TINYINT UNSIGNED,
    `ex_complementario` TINYINT UNSIGNED,
    `ex_regular`        TINYINT UNSIGNED,
    `observaciones`     TEXT,
    PRIMARY KEY (`alumno_id`, `materia_curso_id`, `anio`),
    CONSTRAINT `fk_rf_alumno` FOREIGN KEY (`alumno_id`)       REFERENCES `alumnos`      (`id`),
    CONSTRAINT `fk_rf_mc`     FOREIGN KEY (`materia_curso_id`) REFERENCES `materia_curso` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ═════════════════════════════════════════════
-- DATOS INICIALES
-- ═════════════════════════════════════════════

-- Roles iniciales
INSERT IGNORE INTO `roles` (nombre, descripcion, nivel_jerarquia) VALUES
('Administrador', 'Acceso total al sistema y configuración técnica', 1),
('Directivo',     'Puede gestionar coordinadores y docentes',        2),
('Coordinador',   'Puede gestionar docentes',                        3),
('Docente',       'Acceso a sus propias materias y alumnos',         4);

-- Permisos del sistema
INSERT IGNORE INTO `permisos` (clave, descripcion, modulo) VALUES
('gestionar_usuarios',       'Ver y editar lista de usuarios',            'usuarios'),
('crear_directivos',         'Crear usuarios con rol Directivo',          'usuarios'),
('crear_coordinadores',      'Crear usuarios con rol Coordinador',        'usuarios'),
('crear_docentes',           'Crear usuarios con rol Docente',            'usuarios'),
('gestionar_roles',          'Crear y editar roles del sistema',          'roles'),
('gestionar_permisos',       'Asignar permisos a los roles',              'roles'),
('crear_materias',           'Crear nuevas materias',                     'materias'),
('gestionar_materias',       'Editar y eliminar cualquier materia',       'materias');

-- Permisos por rol: Administrador tiene todos
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
SELECT r.id, p.id FROM roles r, permisos p WHERE LOWER(r.nombre) = 'administrador';

-- Permisos por rol: Directivo
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
SELECT r.id, p.id FROM roles r
JOIN permisos p ON p.clave IN ('gestionar_usuarios','crear_coordinadores','crear_docentes','crear_materias','gestionar_materias')
WHERE LOWER(r.nombre) = 'directivo';

-- Permisos por rol: Coordinador
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
SELECT r.id, p.id FROM roles r
JOIN permisos p ON p.clave IN ('gestionar_usuarios','crear_docentes','crear_materias')
WHERE LOWER(r.nombre) = 'coordinador';

-- Docente: sin permisos de sistema por defecto (se otorgan individualmente desde Roles)
