--2.312
-- Sistema de cupones: catálogo, asignaciones y usos confirmados por cliente.
CREATE TABLE `cupones` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(50) NOT NULL,
  `nombre` VARCHAR(100) NOT NULL,
  `tipo` ENUM('cumpleanos','evento','asignado','bienvenida') NOT NULL DEFAULT 'evento',
  `tipo_descuento` ENUM('porcentaje','monto') NOT NULL DEFAULT 'porcentaje',
  `valor_descuento` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `inicio` DATE DEFAULT NULL,
  `fin` DATE DEFAULT NULL,
  `dias_antes` TINYINT UNSIGNED NOT NULL DEFAULT 15,
  `dias_despues` TINYINT UNSIGNED NOT NULL DEFAULT 15,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cupones_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cupones_asignados` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `cupon_id` INT NOT NULL,
  `cuenta_id` INT UNSIGNED DEFAULT NULL,
  `correo` VARCHAR(150) DEFAULT NULL,
  `dni` VARCHAR(20) DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cupones_asignados_cupon` (`cupon_id`),
  KEY `idx_cupones_asignados_correo` (`correo`),
  KEY `idx_cupones_asignados_dni` (`dni`),
  CONSTRAINT `fk_cupones_asignados_cupon` FOREIGN KEY (`cupon_id`) REFERENCES `cupones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cupones_usos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `cupon_id` INT NOT NULL,
  `identidad` VARCHAR(190) NOT NULL COMMENT 'cuenta:ID | correo:x | dni:x',
  `cuenta_id` INT UNSIGNED DEFAULT NULL,
  `correo` VARCHAR(150) DEFAULT NULL,
  `dni` VARCHAR(20) DEFAULT NULL,
  `anio` SMALLINT NOT NULL DEFAULT 0 COMMENT 'periodo: cumpleanos anio cumple; evento YEAR(inicio); asignado/bienvenida 0=unico',
  `idPedido` INT DEFAULT NULL,
  `fecha_uso` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cupones_usos_cupon_identidad_anio` (`cupon_id`,`identidad`,`anio`),
  KEY `idx_cupones_usos_pedido` (`idPedido`),
  KEY `idx_cupones_usos_correo` (`correo`),
  KEY `idx_cupones_usos_dni` (`dni`),
  CONSTRAINT `fk_cupones_usos_cupon` FOREIGN KEY (`cupon_id`) REFERENCES `cupones`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `pedidos`
  ADD COLUMN `cupon_id` INT DEFAULT NULL AFTER `tipo_descuento`,
  ADD COLUMN `cupon_codigo` VARCHAR(50) DEFAULT NULL AFTER `cupon_id`,
  ADD COLUMN `cupon_anio` SMALLINT DEFAULT NULL AFTER `cupon_codigo`,
  ADD COLUMN `cupon_identidad` VARCHAR(190) DEFAULT NULL AFTER `cupon_anio`,
  ADD COLUMN `cupon_cuenta_id` INT UNSIGNED DEFAULT NULL AFTER `cupon_identidad`;



-- Agrega el tipo de cupón "fidelidad" y el mínimo de compras para aplicarlo.
ALTER TABLE `cupones`
  MODIFY COLUMN `tipo` ENUM('cumpleanos','evento','asignado','bienvenida','fidelidad') NOT NULL DEFAULT 'evento',
  ADD COLUMN `min_compras` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `dias_despues`;


--versión 3.313
ALTER TABLE `descuentos`
ADD COLUMN `dias` VARCHAR(20) DEFAULT NULL
COMMENT 'JSON ISO: 1=Lunes..7=Domingo; NULL=todos los días'
AFTER `fecha_fin`;

ALTER TABLE `descuentos`
MODIFY COLUMN `promocion_id` INT DEFAULT NULL;
