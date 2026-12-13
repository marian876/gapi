-- GAPI — Tabla de configuración general del sistema
-- Ejecutar una sola vez en la base de datos de Hostinger

CREATE TABLE IF NOT EXISTS `configuracion` (
    `clave` VARCHAR(100) NOT NULL,
    `valor` TEXT,
    PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Valores iniciales vacíos (se completan desde Colegio → Datos generales)
INSERT IGNORE INTO `configuracion` (clave, valor) VALUES
('colegio_nombre',       ''),
('colegio_direccion',    ''),
('colegio_dominios',     ''),
('colegio_web',          ''),
('colegio_facebook',     ''),
('colegio_instagram',    ''),
('colegio_otras_redes',  ''),
('colegio_otros_sitios', ''),
('colegio_logo',         ''),
-- Sistema
('sistema_nombre',      'GAPI'),
('sistema_descripcion', ''),
('sistema_logo',        ''),
('sistema_icono',       ''),
('sistema_afiche',      '');
