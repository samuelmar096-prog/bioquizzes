-- ============================================================
-- BIOQUIZZES v2 — Schema completo
-- Ejecutar sobre base de datos limpia o como patch (ver abajo)
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ============================================================
-- TABLA: usuarios
-- ============================================================
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `rol` enum('admin','estudiante') DEFAULT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `tema` enum('dark','light') DEFAULT 'dark',
  `codigo_invitacion` varchar(32) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `usuarios` (`id`,`nombre`,`email`,`password`,`rol`,`tema`) VALUES
(1,'jose','jose@gmail.com','$2y$10$9HFef16JLjfr0grR5U/7heY79Ufqh9IVl66lXSlGgHzL5TZTZ30Hy','admin','dark'),
(2,'hola','hola@gmail.com','$2y$10$/vG.IzNCIiDqpKJ090k9EeSH/Kg6Nv8aravTp1Trs36o0xDcOiU56','estudiante','dark');

-- ============================================================
-- TABLA: grupos
-- ============================================================
CREATE TABLE IF NOT EXISTS `grupos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `creado_por` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `grupos` (`id`,`nombre`,`descripcion`,`creado_por`) VALUES (1,'10B','Grupo base de prueba',1);

-- ============================================================
-- TABLA: invitaciones
-- ============================================================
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

-- ============================================================
-- TABLA: cuestionarios
-- ============================================================
CREATE TABLE IF NOT EXISTS `cuestionarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `instrucciones` text DEFAULT NULL,
  `creado_por` int(11) DEFAULT NULL,
  `grupo_id` int(11) DEFAULT NULL,
  `tiempo_limite` int(11) DEFAULT NULL COMMENT 'minutos, NULL = sin limite',
  `intentos_max` int(11) DEFAULT 1 COMMENT '0 = ilimitado',
  `nota_minima` decimal(3,2) DEFAULT 3.50,
  `modo_practica` tinyint(1) DEFAULT 0,
  `fecha_apertura` datetime DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `periodo_id` int(11) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `creado_por` (`creado_por`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `cuestionarios` (`id`,`titulo`,`descripcion`,`creado_por`,`intentos_max`,`nota_minima`) VALUES
(1,'hola','sa',1,1,3.00),(2,'adios','prueba',1,1,3.00),(3,'prueba','prueba',1,1,3.00),
(4,'asda','asd',1,1,3.00),(5,'prueba 1','212',1,1,3.00);

-- ============================================================
-- TABLA: preguntas
-- ============================================================
CREATE TABLE IF NOT EXISTS `preguntas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cuestionario_id` int(11) DEFAULT NULL,
  `tipo` varchar(30) NOT NULL DEFAULT 'multiple',
  `pregunta` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `opcion1` varchar(255) DEFAULT NULL,
  `opcion2` varchar(255) DEFAULT NULL,
  `opcion3` varchar(255) DEFAULT NULL,
  `opcion4` varchar(255) DEFAULT NULL,
  `correcta` int(11) DEFAULT NULL,
  `explicacion` text DEFAULT NULL,
  `config_json` longtext DEFAULT NULL,
  `banco` tinyint(1) DEFAULT 0 COMMENT '1 = disponible en banco global',
  PRIMARY KEY (`id`),
  KEY `cuestionario_id` (`cuestionario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `preguntas` (`id`,`cuestionario_id`,`tipo`,`pregunta`,`opcion1`,`opcion2`,`opcion3`,`opcion4`,`correcta`,`explicacion`) VALUES
(1,1,'multiple','sas','as','as','as','as',2,NULL),
(2,1,'multiple','as','as','as','as','as',1,NULL),
(3,2,'multiple','adios','no','no','no','si',4,'sos una decepcion'),
(4,3,'multiple','pregunta','1','2','3','4',4,'hola'),
(5,3,'multiple','pregunta 2','1','2','3','4',2,''),
(6,4,'multiple','sad','ad','as','asd','asd',2,'asd'),
(7,5,'multiple','12','12','12','12','3',4,'wafassfasfasf');

-- ============================================================
-- TABLA: intentos
-- ============================================================
CREATE TABLE IF NOT EXISTS `intentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `estudiante_id` int(11) DEFAULT NULL,
  `cuestionario_id` int(11) DEFAULT NULL,
  `nota` decimal(3,2) DEFAULT NULL,
  `nota_final` decimal(3,2) DEFAULT NULL COMMENT 'nota tras calificacion manual',
  `es_practica` tinyint(1) DEFAULT 0,
  `tiempo_usado` int(11) DEFAULT NULL COMMENT 'segundos',
  `fecha_entrega` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `estudiante_id` (`estudiante_id`),
  KEY `cuestionario_id` (`cuestionario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `intentos` (`id`,`estudiante_id`,`cuestionario_id`,`nota`,`es_practica`) VALUES
(1,2,1,2.50,0),(2,2,2,5.00,0),(3,2,3,5.00,0),(4,2,4,0.00,0);

-- ============================================================
-- TABLA: respuestas_intento
-- ============================================================
CREATE TABLE IF NOT EXISTS `respuestas_intento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `intento_id` int(11) NOT NULL,
  `pregunta_id` int(11) NOT NULL,
  `respuesta_elegida` int(11) DEFAULT NULL,
  `respuesta_texto` text DEFAULT NULL,
  `puntos_manual` decimal(4,2) DEFAULT NULL COMMENT 'calificacion manual de preguntas abiertas',
  PRIMARY KEY (`id`),
  KEY `intento_id` (`intento_id`),
  KEY `pregunta_id` (`pregunta_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `respuestas_intento` (`intento_id`,`pregunta_id`,`respuesta_elegida`) VALUES
(2,3,4),(3,4,4),(3,5,2),(4,6,1);

-- ============================================================
-- TABLA: mensajes
-- ============================================================
CREATE TABLE IF NOT EXISTS `mensajes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `remitente_id` int(11) NOT NULL,
  `destinatario_id` int(11) NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `mensaje` text NOT NULL,
  `leido` tinyint(1) NOT NULL DEFAULT 0,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rem` (`remitente_id`),
  KEY `idx_dest` (`destinatario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLA: log_actividad
-- ============================================================
CREATE TABLE IF NOT EXISTS `log_actividad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `detalle` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABLA: notificaciones
-- ============================================================
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `mensaje` varchar(255) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `leida` tinyint(1) DEFAULT 0,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ============================================================
-- TABLA: periodos
-- ============================================================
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

-- ============================================================
-- FOREIGN KEYS
-- ============================================================
ALTER TABLE `cuestionarios`
  ADD CONSTRAINT `cuest_ibfk_1` FOREIGN KEY (`creado_por`) REFERENCES `usuarios` (`id`);

ALTER TABLE `intentos`
  ADD CONSTRAINT `int_ibfk_1` FOREIGN KEY (`estudiante_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `int_ibfk_2` FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`) ON DELETE CASCADE;

ALTER TABLE `mensajes`
  ADD CONSTRAINT `msg_ibfk_1` FOREIGN KEY (`remitente_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `msg_ibfk_2` FOREIGN KEY (`destinatario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

ALTER TABLE `preguntas`
  ADD CONSTRAINT `preg_ibfk_1` FOREIGN KEY (`cuestionario_id`) REFERENCES `cuestionarios` (`id`) ON DELETE CASCADE;

ALTER TABLE `respuestas_intento`
  ADD CONSTRAINT `ri_ibfk_1` FOREIGN KEY (`intento_id`) REFERENCES `intentos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ri_ibfk_2` FOREIGN KEY (`pregunta_id`) REFERENCES `preguntas` (`id`) ON DELETE CASCADE;

ALTER TABLE `log_actividad`
  ADD CONSTRAINT `log_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notif_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

COMMIT;
