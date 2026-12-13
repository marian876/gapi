-- ═══════════════════════════════════════════════════════════
-- GAPI — Script de actualización acumulativo
-- Podés ejecutarlo cuantas veces quieras: no rompe nada si
-- las tablas o columnas ya existen.
-- Cómo usarlo: phpMyAdmin → seleccioná tu BD → pestaña SQL → pegá esto → Ejecutar
-- ═══════════════════════════════════════════════════════════

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ───────────────────────────────────────────────────────────
-- TABLAS (se crean solo si no existen)
-- ───────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `roles` (
    `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`          VARCHAR(100) NOT NULL UNIQUE,
    `descripcion`     VARCHAR(255),
    `nivel_jerarquia` TINYINT UNSIGNED NOT NULL COMMENT '1=máximo. Mayor número = menos privilegios.',
    `activo`          TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permisos` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `clave`       VARCHAR(100) NOT NULL UNIQUE,
    `descripcion` VARCHAR(255) NOT NULL,
    `modulo`      VARCHAR(50)  NOT NULL DEFAULT 'general'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rol_permisos` (
    `rol_id`     INT UNSIGNED NOT NULL,
    `permiso_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`rol_id`, `permiso_id`),
    CONSTRAINT `fk_rp_rol`     FOREIGN KEY (`rol_id`)     REFERENCES `roles`    (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_permiso` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `profesores` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`        VARCHAR(100) NOT NULL,
    `apellido`      VARCHAR(100) NOT NULL DEFAULT '',
    `email`         VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `rol_id`        INT UNSIGNED,
    `activo`        TINYINT(1)   NOT NULL DEFAULT 1,
    `creado_en`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_profesores_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cursos` (
    `id`     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `ciclo`  VARCHAR(50)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materias` (
    `id`                           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`                       VARCHAR(150) NOT NULL,
    `ciclo`                        VARCHAR(50)  NOT NULL,
    `profesor_id`                  INT UNSIGNED,
    `porcentaje_umbral_aprobacion` DECIMAL(5,2) NOT NULL DEFAULT 70.00,
    CONSTRAINT `fk_materias_profesor` FOREIGN KEY (`profesor_id`) REFERENCES `profesores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `materia_curso` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `materia_id`  INT UNSIGNED NOT NULL,
    `curso_id`    INT UNSIGNED NOT NULL,
    `profesor_id` INT UNSIGNED NOT NULL,
    UNIQUE KEY `uk_materia_curso` (`materia_id`, `curso_id`),
    CONSTRAINT `fk_mc_materia`  FOREIGN KEY (`materia_id`)  REFERENCES `materias`   (`id`),
    CONSTRAINT `fk_mc_curso`    FOREIGN KEY (`curso_id`)    REFERENCES `cursos`      (`id`),
    CONSTRAINT `fk_mc_profesor` FOREIGN KEY (`profesor_id`) REFERENCES `profesores`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `alumnos` (
    `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre_completo` VARCHAR(200) NOT NULL,
    `curso_id`        INT UNSIGNED NOT NULL,
    `email`           VARCHAR(255),
    CONSTRAINT `fk_alumnos_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `etapas` (
    `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `materia_curso_id` INT UNSIGNED NOT NULL,
    `nombre`           VARCHAR(100) NOT NULL,
    `orden`            TINYINT UNSIGNED NOT NULL,
    `fecha_inicio`     DATE,
    `fecha_fin`        DATE,
    CONSTRAINT `fk_etapas_mc` FOREIGN KEY (`materia_curso_id`) REFERENCES `materia_curso` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tareas` (
    `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `etapa_id`         INT UNSIGNED NOT NULL,
    `nombre`           VARCHAR(255) NOT NULL,
    `categoria`        ENUM('CP','CI','CD') NOT NULL,
    `puntaje_maximo`   DECIMAL(8,2) NOT NULL,
    `cuenta_puntaje`   TINYINT(1)   NOT NULL DEFAULT 1,
    `fecha_entrega`    DATE,
    `origen`           ENUM('manual','teams') NOT NULL DEFAULT 'manual',
    `tarea_externa_id` VARCHAR(255),
    CONSTRAINT `fk_tareas_etapa` FOREIGN KEY (`etapa_id`) REFERENCES `etapas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    `observacion`            TEXT,
    PRIMARY KEY (`alumno_id`, `etapa_id`),
    CONSTRAINT `fk_re_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`),
    CONSTRAINT `fk_re_etapa`  FOREIGN KEY (`etapa_id`)  REFERENCES `etapas`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
    CONSTRAINT `fk_rf_alumno` FOREIGN KEY (`alumno_id`)        REFERENCES `alumnos`       (`id`),
    CONSTRAINT `fk_rf_mc`     FOREIGN KEY (`materia_curso_id`) REFERENCES `materia_curso` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `historico_notas` (
    `id`               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `alumno_id`        INT UNSIGNED NOT NULL,
    `materia_curso_id` INT UNSIGNED NOT NULL,
    `periodo_id`       INT UNSIGNED NOT NULL,
    `nota`             TINYINT UNSIGNED,
    `puntaje_total`    DECIMAL(8,2),
    `creado_en`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_hn` (`alumno_id`, `materia_curso_id`, `periodo_id`),
    CONSTRAINT `fk_hn_alumno`  FOREIGN KEY (`alumno_id`)        REFERENCES `alumnos`             (`id`),
    CONSTRAINT `fk_hn_mc`      FOREIGN KEY (`materia_curso_id`) REFERENCES `materia_curso`        (`id`),
    CONSTRAINT `fk_hn_periodo` FOREIGN KEY (`periodo_id`)       REFERENCES `periodos_anecdoticos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- COLUMNAS NUEVAS (se agregan solo si no existen)
-- ───────────────────────────────────────────────────────────

-- profesores: nuevas columnas (se agregan solo si no existen)
ALTER TABLE `profesores`
    ADD COLUMN IF NOT EXISTS `apellido` VARCHAR(100) NOT NULL DEFAULT '' AFTER `nombre`,
    ADD COLUMN IF NOT EXISTS `rol_id`   INT UNSIGNED AFTER `password_hash`;

-- FK de rol_id (drop+add para que sea idempotente)
ALTER TABLE `profesores` DROP FOREIGN KEY IF EXISTS `fk_profesores_rol`;
ALTER TABLE `profesores` ADD CONSTRAINT `fk_profesores_rol` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`);

-- Migrar rol_sistema → rol_id para usuarios existentes
UPDATE `profesores` p
JOIN `roles` r ON r.nombre = p.rol_sistema
SET p.rol_id = r.id
WHERE p.rol_id IS NULL;

-- Tabla de solicitudes de cuenta (auto-registro con aprobación)
CREATE TABLE IF NOT EXISTS `solicitudes_cuenta` (
    `id`              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`          VARCHAR(100) NOT NULL,
    `apellido`        VARCHAR(100) NOT NULL,
    `email`           VARCHAR(255) NOT NULL,
    `password_hash`   VARCHAR(255) NOT NULL,
    `rol_id`          INT UNSIGNED NOT NULL,
    `estado`          ENUM('pendiente','aprobada','rechazada') NOT NULL DEFAULT 'pendiente',
    `revisado_por`    INT UNSIGNED,
    `motivo_rechazo`  TEXT,
    `fecha_solicitud` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `fecha_revision`  DATETIME,
    CONSTRAINT `fk_sc_rol`     FOREIGN KEY (`rol_id`)       REFERENCES `roles`     (`id`),
    CONSTRAINT `fk_sc_revisor` FOREIGN KEY (`revisado_por`) REFERENCES `profesores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ───────────────────────────────────────────────────────────
-- DATOS INICIALES (INSERT IGNORE: no falla si ya existen)
-- ───────────────────────────────────────────────────────────

-- Roles
INSERT IGNORE INTO `roles` (nombre, descripcion, nivel_jerarquia) VALUES
    ('Administrador', 'Acceso total al sistema',                        1),
    ('Directivo',     'Puede gestionar coordinadores y docentes',       2),
    ('Coordinador',   'Puede gestionar docentes',                       3),
    ('Docente',       'Acceso a sus propias materias y alumnos',        4);

-- Permisos
INSERT IGNORE INTO `permisos` (clave, descripcion, modulo) VALUES
    ('gestionar_usuarios',   'Ver y editar lista de usuarios',           'usuarios'),
    ('crear_directivos',     'Crear usuarios con rol Directivo',         'usuarios'),
    ('crear_coordinadores',  'Crear usuarios con rol Coordinador',       'usuarios'),
    ('crear_docentes',       'Crear usuarios con rol Docente',           'usuarios'),
    ('aprobar_solicitudes',  'Aprobar o rechazar solicitudes de cuenta', 'usuarios'),
    ('gestionar_roles',      'Crear y editar roles del sistema',         'roles'),
    ('gestionar_permisos',   'Asignar permisos a los roles',             'roles'),
    ('crear_materias',       'Crear nuevas materias',                    'materias'),
    ('gestionar_materias',   'Editar y eliminar cualquier materia',      'materias');

-- Permisos del rol Administrador: todos
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
    SELECT r.id, p.id FROM roles r, permisos p WHERE LOWER(r.nombre) = 'administrador';

-- Permisos del rol Directivo
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
    SELECT r.id, p.id FROM roles r
    JOIN permisos p ON p.clave IN (
        'gestionar_usuarios','aprobar_solicitudes','crear_coordinadores',
        'crear_docentes','crear_materias','gestionar_materias'
    )
    WHERE LOWER(r.nombre) = 'directivo';

-- Permisos del rol Coordinador
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
    SELECT r.id, p.id FROM roles r
    JOIN permisos p ON p.clave IN (
        'gestionar_usuarios','aprobar_solicitudes','crear_docentes','crear_materias'
    )
    WHERE LOWER(r.nombre) = 'coordinador';

-- Docente: sin permisos de sistema por defecto (se otorgan desde /roles/permisos)

-- ───────────────────────────────────────────────────────────
-- MÓDULO CURSOS: grados, especialidades, años académicos
-- ───────────────────────────────────────────────────────────

-- Especialidades (solo Educación Media)
CREATE TABLE IF NOT EXISTS `especialidades` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre`      VARCHAR(150) NOT NULL,
    `descripcion` VARCHAR(255),
    `activo`      TINYINT(1)   NOT NULL DEFAULT 1,
    UNIQUE KEY `uk_especialidad` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed especialidades comunes
INSERT IGNORE INTO `especialidades` (nombre, descripcion) VALUES
    ('Bachillerato Científico',            'Orientación en ciencias naturales y exactas'),
    ('Bachillerato en Informática',        'Orientación en tecnología e informática'),
    ('Bachillerato en Contabilidad',       'Orientación en administración contable'),
    ('Bachillerato en Administración',     'Orientación en gestión administrativa'),
    ('Bachillerato en Ciencias Básicas',   'Orientación en ciencias básicas'),
    ('Bachillerato Técnico Agropecuario',  'Orientación técnica agropecuaria');

-- especialidad_id en materias (nullable — general si es NULL)
ALTER TABLE `materias`
    ADD COLUMN IF NOT EXISTS `especialidad_id` INT UNSIGNED DEFAULT NULL AFTER `ciclo`;
ALTER TABLE `materias` DROP FOREIGN KEY IF EXISTS `fk_mat_especialidad`;
ALTER TABLE `materias`
    ADD CONSTRAINT `fk_mat_especialidad` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`) ON DELETE SET NULL;

-- Grados: definición reutilizable del grado (1° Grado, 2° Grado…)
CREATE TABLE IF NOT EXISTS `grados` (
    `id`     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(100) NOT NULL,
    `ciclo`  ENUM('EEB 1','EEB 2','EEB 3','Educación Media') NOT NULL,
    `orden`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY `uk_grado` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Años académicos (uno activo a la vez)
CREATE TABLE IF NOT EXISTS `anios_academicos` (
    `id`        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `anio`      YEAR        NOT NULL,
    `activo`    TINYINT(1)  NOT NULL DEFAULT 0,
    `creado_en` DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_anio` (`anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extender cursos: grado + especialidad (EM) + sección + año
ALTER TABLE `cursos`
    ADD COLUMN IF NOT EXISTS `grado_id`          INT UNSIGNED  AFTER `ciclo`,
    ADD COLUMN IF NOT EXISTS `anio_academico_id` INT UNSIGNED  AFTER `grado_id`,
    ADD COLUMN IF NOT EXISTS `especialidad_id`   INT UNSIGNED  DEFAULT NULL AFTER `anio_academico_id`,
    ADD COLUMN IF NOT EXISTS `seccion`           CHAR(5)       NOT NULL DEFAULT '' AFTER `especialidad_id`,
    ADD COLUMN IF NOT EXISTS `activo`            TINYINT(1)    NOT NULL DEFAULT 1 AFTER `seccion`;

-- FK especialidad en cursos
ALTER TABLE `cursos` DROP FOREIGN KEY IF EXISTS `fk_cursos_especialidad`;
ALTER TABLE `cursos`
    ADD CONSTRAINT `fk_cursos_especialidad` FOREIGN KEY (`especialidad_id`) REFERENCES `especialidades` (`id`) ON DELETE RESTRICT;

-- FKs de cursos (drop+add para ser idempotente)
ALTER TABLE `cursos` DROP FOREIGN KEY IF EXISTS `fk_cursos_grado`;
ALTER TABLE `cursos` DROP FOREIGN KEY IF EXISTS `fk_cursos_anio`;
ALTER TABLE `cursos`
    ADD CONSTRAINT `fk_cursos_grado` FOREIGN KEY (`grado_id`)          REFERENCES `grados`           (`id`),
    ADD CONSTRAINT `fk_cursos_anio`  FOREIGN KEY (`anio_academico_id`) REFERENCES `anios_academicos` (`id`);

-- Nuevo permiso
INSERT IGNORE INTO `permisos` (clave, descripcion, modulo) VALUES
    ('gestionar_cursos', 'Gestionar grados, secciones y asignaciones docentes', 'cursos');

-- Asignar permiso a administrador, directivo y coordinador
INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
    SELECT r.id, p.id FROM roles r
    JOIN permisos p ON p.clave = 'gestionar_cursos'
    WHERE r.nombre IN ('administrador','directivo','coordinador');

-- Seed: grados del sistema educativo paraguayo
INSERT IGNORE INTO `grados` (nombre, ciclo, orden) VALUES
    ('1° Grado', 'EEB 1', 1), ('2° Grado', 'EEB 1', 2), ('3° Grado', 'EEB 1', 3),
    ('4° Grado', 'EEB 2', 4), ('5° Grado', 'EEB 2', 5), ('6° Grado', 'EEB 2', 6),
    ('7° Grado', 'EEB 3', 7), ('8° Grado', 'EEB 3', 8), ('9° Grado', 'EEB 3', 9),
    ('1° Año',   'Educación Media', 10), ('2° Año', 'Educación Media', 11), ('3° Año', 'Educación Media', 12);

-- Seed: año actual como activo
INSERT IGNORE INTO `anios_academicos` (anio, activo) VALUES (YEAR(NOW()), 1);

-- resultado_etapa: agregar columnas R/I si no existen
ALTER TABLE `resultado_etapa`
    ADD COLUMN IF NOT EXISTS `responsabilidad`        ENUM('I','A','B','MB','E')          AFTER `nota`,
    ADD COLUMN IF NOT EXISTS `responsabilidad_origen` ENUM('sugerido','manual') NOT NULL DEFAULT 'manual' AFTER `responsabilidad`,
    ADD COLUMN IF NOT EXISTS `integracion`            ENUM('I','A','B','MB','E')          AFTER `responsabilidad_origen`,
    ADD COLUMN IF NOT EXISTS `integracion_origen`     ENUM('sugerido','manual') NOT NULL DEFAULT 'manual' AFTER `integracion`;

SET FOREIGN_KEY_CHECKS = 1;

-- Permiso: Docentes pueden acceder a Planilla y Escala
INSERT IGNORE INTO `permisos` (clave, descripcion, modulo)
    VALUES ('acceder_proceso', 'Acceder a Planilla y Escala', 'proceso');

INSERT IGNORE INTO `rol_permisos` (rol_id, permiso_id)
    SELECT r.id, p.id FROM roles r
    JOIN permisos p ON p.clave = 'acceder_proceso'
    WHERE LOWER(r.nombre) = 'docente';

-- resultado_etapa: agregar columna observacion si no existe
ALTER TABLE `resultado_etapa`
    ADD COLUMN IF NOT EXISTS `observacion` TEXT NULL AFTER `integracion_origen`;

-- tareas: agregar columna cuenta_puntaje si no existe
ALTER TABLE `tareas`
    ADD COLUMN IF NOT EXISTS `cuenta_puntaje` TINYINT(1) NOT NULL DEFAULT 1 AFTER `puntaje_maximo`;

-- periodos_anecdoticos: fechas de cierre del registro anecdótico
CREATE TABLE IF NOT EXISTS `periodos_anecdoticos` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `anio_academico_id` INT UNSIGNED NOT NULL,
    `numero`            TINYINT UNSIGNED NOT NULL,
    `etapa`             TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `fecha_inicio`      DATE NOT NULL,
    `fecha_fin`         DATE NOT NULL,
    UNIQUE KEY `uk_pa_periodo` (`anio_academico_id`, `numero`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- anotaciones_anecdoticas: registro anecdótico por alumno y curso
CREATE TABLE IF NOT EXISTS `anotaciones_anecdoticas` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `alumno_id`        INT UNSIGNED NOT NULL,
    `materia_curso_id` INT UNSIGNED NOT NULL,
    `tipo`             VARCHAR(30)  NOT NULL,
    `signo`            TINYINT(1)   NULL COMMENT '1=positivo, 0=negativo, NULL=no aplica',
    `fecha`            DATE         NOT NULL,
    `texto`            TEXT         NOT NULL DEFAULT '',
    INDEX `idx_aa_mc` (`materia_curso_id`),
    INDEX `idx_aa_al` (`alumno_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- columna etapa si la tabla ya existía sin ella
ALTER TABLE `periodos_anecdoticos`
    ADD COLUMN IF NOT EXISTS `etapa` TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER `numero`;

-- nombre del alumno tal como aparece en el Registro oficial (PDF del colegio)
-- nombre_completo = nombre en Teams/sistema; nombre_registro = nombre oficial del Registro
ALTER TABLE `alumnos`
    ADD COLUMN IF NOT EXISTS `nombre_registro` VARCHAR(200) NULL DEFAULT NULL AFTER `nombre_completo`;

-- ───────────────────────────────────────────────────────────
-- Atención a la Diversidad
-- ───────────────────────────────────────────────────────────

-- Alumnos con programa ADiversidad y sus recomendaciones
CREATE TABLE IF NOT EXISTS `adiversidad_registros` (
    `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `anio_academico_id` INT UNSIGNED NOT NULL,
    `nombre_pdf`        VARCHAR(200) NOT NULL,
    `grado`             TINYINT UNSIGNED NOT NULL COMMENT '1=Primer 2=Segundo 3=Tercer Curso (Nivel Medio) / 7-9=Tercer Ciclo',
    `seccion`           VARCHAR(15) NOT NULL COMMENT 'Ej: A BATAN, B BATIN, A',
    `recomendaciones`   TEXT NOT NULL DEFAULT '',
    `creado_en`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`anio_academico_id`) REFERENCES `anios_academicos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la tabla ya existía con la estructura vieja, actualizar columnas:
ALTER TABLE `adiversidad_registros`
    MODIFY COLUMN `seccion` VARCHAR(15) NOT NULL,
    MODIFY COLUMN `grado`   TINYINT UNSIGNED NOT NULL;

-- Informes de seguimiento docente por alumno ADiversidad
CREATE TABLE IF NOT EXISTS `adiversidad_informes` (
    `id`          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `registro_id` INT UNSIGNED NOT NULL,
    `autor_id`    INT UNSIGNED NOT NULL,
    `contenido`   TEXT NOT NULL,
    `fecha`       DATE NOT NULL,
    `creado_en`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`registro_id`) REFERENCES `adiversidad_registros`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`autor_id`)    REFERENCES `profesores`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seguimiento de medidas para alumnos aplazados (nota 1)
CREATE TABLE IF NOT EXISTS `aplazado_seguimiento` (
    `id`                     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `alumno_id`              INT UNSIGNED NOT NULL,
    `materia_curso_id`       INT UNSIGNED NOT NULL,
    `etapa`                  TINYINT(1) NOT NULL DEFAULT 1,
    `anotaciones`            TINYINT(1) NOT NULL DEFAULT 0,
    `entrevista`             TINYINT(1) NOT NULL DEFAULT 0,
    `mensaje_privado`        TINYINT(1) NOT NULL DEFAULT 0,
    `notificacion`           TINYINT(1) NOT NULL DEFAULT 0,
    `notificaciones`         TEXT NULL COMMENT 'JSON: {"actual":N,"estados":{"1":"enviado|firmado",...}}',
    `entrevista_coordinador` TINYINT(1) NOT NULL DEFAULT 0,
    `entrevista_padres`      TINYINT(1) NOT NULL DEFAULT 0,
    `comentario`             TEXT NOT NULL DEFAULT '',
    `profesor_id`            INT UNSIGNED NOT NULL DEFAULT 0,
    `actualizado_en`         TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_aseg` (`alumno_id`, `materia_curso_id`, `etapa`),
    CONSTRAINT `fk_aseg_alumno` FOREIGN KEY (`alumno_id`) REFERENCES `alumnos` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_aseg_mc`     FOREIGN KEY (`materia_curso_id`) REFERENCES `materia_curso` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Si la tabla ya existía SIN la columna de notificaciones, ejecutá UNA sola vez:
--   ALTER TABLE `aplazado_seguimiento`
--       ADD COLUMN `notificaciones` TEXT NULL AFTER `notificacion`;

-- ───────────────────────────────────────────────────────────
-- FIN — podés ejecutar este script en cualquier momento
-- sin miedo a romper datos existentes.
-- ───────────────────────────────────────────────────────────
