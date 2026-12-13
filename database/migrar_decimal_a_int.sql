-- GAPI — Migración: DECIMAL → INT para puntajes
-- Convierte todas las columnas DECIMAL que almacenan puntajes a INT,
-- redondeando los valores existentes al entero más cercano.
-- ATENCIÓN: ejecutar en la BD de producción DESPUÉS de hacer backup.

SET FOREIGN_KEY_CHECKS = 0;

-- 1. tareas.puntaje_maximo
ALTER TABLE `tareas`
  MODIFY COLUMN `puntaje_maximo` INT UNSIGNED NOT NULL
  COMMENT 'Puntaje máximo de la tarea (entero)';

-- 2. calificaciones.puntos_obtenidos
-- Primero redondear valores existentes
UPDATE `calificaciones` SET `puntos_obtenidos` = ROUND(`puntos_obtenidos`);
ALTER TABLE `calificaciones`
  MODIFY COLUMN `puntos_obtenidos` INT UNSIGNED
  COMMENT 'Puntos obtenidos por el alumno (entero)';

-- 3. resultado_etapa (cp, ci, cd, total)
UPDATE `resultado_etapa` SET
  `cp_obtenido`   = ROUND(`cp_obtenido`),
  `ci_obtenido`   = ROUND(`ci_obtenido`),
  `cd_obtenido`   = ROUND(`cd_obtenido`),
  `puntaje_total` = ROUND(`puntaje_total`);

ALTER TABLE `resultado_etapa`
  MODIFY COLUMN `cp_obtenido`   INT UNSIGNED NOT NULL DEFAULT 0,
  MODIFY COLUMN `ci_obtenido`   INT UNSIGNED NOT NULL DEFAULT 0,
  MODIFY COLUMN `cd_obtenido`   INT UNSIGNED NOT NULL DEFAULT 0,
  MODIFY COLUMN `puntaje_total` INT UNSIGNED NOT NULL DEFAULT 0;

-- 4. resultado_final.suma_calific
UPDATE `resultado_final` SET `suma_calific` = ROUND(`suma_calific`);
ALTER TABLE `resultado_final`
  MODIFY COLUMN `suma_calific` INT UNSIGNED;

-- 5. Agregar '' al ENUM de categoria en tareas (para tareas auxiliares)
ALTER TABLE `tareas`
  MODIFY COLUMN `categoria` ENUM('CP','CI','CD','') NOT NULL DEFAULT 'CP';

SET FOREIGN_KEY_CHECKS = 1;
