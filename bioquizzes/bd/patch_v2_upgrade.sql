-- ============================================================
-- BIOQUIZZES v2 PATCH — ejecutar si ya tienes la BD existente
-- ============================================================

-- Nuevas columnas en tablas existentes
ALTER TABLE `usuarios`
  ADD COLUMN IF NOT EXISTS `grupo_id` int(11) DEFAULT NULL AFTER `rol`,
  ADD COLUMN IF NOT EXISTS `avatar` varchar(255) DEFAULT NULL AFTER `grupo_id`,
  ADD COLUMN IF NOT EXISTS `tema` enum('dark','light') DEFAULT 'dark' AFTER `avatar`,
  ADD COLUMN IF NOT EXISTS `codigo_invitacion` varchar(32) DEFAULT NULL AFTER `tema`,
  ADD COLUMN IF NOT EXISTS `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp() AFTER `codigo_invitacion`;

ALTER TABLE `cuestionarios`
  ADD COLUMN IF NOT EXISTS `instrucciones` text DEFAULT NULL AFTER `descripcion`,
  ADD COLUMN IF NOT EXISTS `grupo_id` int(11) DEFAULT NULL AFTER `creado_por`,
  ADD COLUMN IF NOT EXISTS `tiempo_limite` int(11) DEFAULT NULL AFTER `grupo_id`,
  ADD COLUMN IF NOT EXISTS `intentos_max` int(11) DEFAULT 1 AFTER `tiempo_limite`,
  ADD COLUMN IF NOT EXISTS `nota_minima` decimal(3,2) DEFAULT 3.50 AFTER `intentos_max`,
  ADD COLUMN IF NOT EXISTS `modo_practica` tinyint(1) DEFAULT 0 AFTER `nota_minima`,
  ADD COLUMN IF NOT EXISTS `periodo_id` int(11) DEFAULT NULL AFTER `modo_practica`,
  ADD COLUMN IF NOT EXISTS `fecha_apertura` datetime DEFAULT NULL AFTER `periodo_id`,
  ADD COLUMN IF NOT EXISTS `fecha_cierre` datetime DEFAULT NULL AFTER `fecha_apertura`;

ALTER TABLE `preguntas`
  ADD COLUMN IF NOT EXISTS `tipo` varchar(30) NOT NULL DEFAULT 'multiple' AFTER `cuestionario_id`,
  ADD COLUMN IF NOT EXISTS `imagen` varchar(255) DEFAULT NULL AFTER `pregunta`,
  ADD COLUMN IF NOT EXISTS `config_json` longtext DEFAULT NULL AFTER `explicacion`,
  ADD COLUMN IF NOT EXISTS `banco` tinyint(1) DEFAULT 0 AFTER `config_json`;

ALTER TABLE `intentos`
  ADD COLUMN IF NOT EXISTS `nota_final` decimal(3,2) DEFAULT NULL AFTER `nota`,
  ADD COLUMN IF NOT EXISTS `es_practica` tinyint(1) DEFAULT 0 AFTER `nota_final`,
  ADD COLUMN IF NOT EXISTS `tiempo_usado` int(11) DEFAULT NULL AFTER `es_practica`;

ALTER TABLE `respuestas_intento`
  ADD COLUMN IF NOT EXISTS `respuesta_texto` text DEFAULT NULL AFTER `respuesta_elegida`,
  ADD COLUMN IF NOT EXISTS `puntos_manual` decimal(4,2) DEFAULT NULL AFTER `respuesta_texto`;

-- Nuevas tablas
CREATE TABLE IF NOT EXISTS `grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `creado_por` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `periodos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `creado_por` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `invitaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(32) NOT NULL,
  `creado_por` int(11) NOT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `usos_max` int(11) DEFAULT 0,
  `usos_actuales` int(11) DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `log_actividad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `detalle` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `mensaje` varchar(255) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `leida` tinyint(1) DEFAULT 0,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `grupos` (`id`,`nombre`,`descripcion`,`creado_por`) VALUES (1,'10B','Grupo base de prueba',1);

-- ============================================================
-- PATCH: cambios requeridos (ejecutar si ya tienes la BD)
-- ============================================================

-- Cambiar nota_minima por defecto a 3.50
ALTER TABLE `cuestionarios` MODIFY COLUMN `nota_minima` decimal(3,2) DEFAULT 3.50;

-- Actualizar todos los cuestionarios existentes a nota_minima 3.50
UPDATE `cuestionarios` SET `nota_minima` = 3.50 WHERE `nota_minima` = 3.00;

-- Asegurar que grupo_id existe en cuestionarios
ALTER TABLE `cuestionarios` ADD COLUMN IF NOT EXISTS `grupo_id` int(11) DEFAULT NULL AFTER `creado_por`;

-- Asegurar columnas en respuestas_intento
ALTER TABLE `respuestas_intento`
  ADD COLUMN IF NOT EXISTS `respuesta_texto` text DEFAULT NULL AFTER `respuesta_elegida`,
  ADD COLUMN IF NOT EXISTS `puntos_manual` decimal(4,2) DEFAULT NULL AFTER `respuesta_texto`;

-- Fix FK constraint on intentos to allow CASCADE delete
ALTER TABLE `intentos` DROP FOREIGN KEY IF EXISTS `int_ibfk_2`;
ALTER TABLE `intentos` ADD CONSTRAINT `int_ibfk_2` FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`) ON DELETE CASCADE;
