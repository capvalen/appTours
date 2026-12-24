

--2.310
-- Agrega alcances "Viajes de promoción" y "Half day" al ENUM de promociones.
ALTER TABLE `promociones`
MODIFY COLUMN `alcance` ENUM('individual', 'pais', 'departamento', 'ciudad', 'tours', 'paquetes', 'viaje_de_promocion', 'half_day')
  NOT NULL DEFAULT 'individual'
  COMMENT 'Alcance del descuento';

ALTER TABLE `cuentas`
ADD COLUMN `dni` VARCHAR(20) DEFAULT NULL AFTER `nombres`,
ADD COLUMN `fecha_nacimiento` DATE DEFAULT NULL AFTER `dni`,
ADD COLUMN `pais_nacionalidad` VARCHAR(100) DEFAULT NULL AFTER `fecha_nacimiento`;

--2.250
-- Agrega los tipos de descuento por umbral de compra (promociones.tipo).
-- En `valor` se guarda el arreglo [monto_minimo, valor_descuento]; ej: [1000,100]
-- significa "compra minima S/ 1000 y se aplica S/ 100 de descuento".
ALTER TABLE `promociones`
MODIFY COLUMN `tipo` ENUM('porcentaje', 'monto', 'combo', 'umbral_monto', 'umbral_porcentaje') NOT NULL;

ALTER TABLE `promociones` MODIFY COLUMN `valor` VARCHAR(30) NOT NULL;

ALTER TABLE `descuentos` MODIFY COLUMN `valor_descuento` VARCHAR(30) NOT NULL;

ALTER TABLE `descuentos`
MODIFY COLUMN `tipo_descuento` ENUM('porcentaje', 'monto', 'combo', 'umbral_monto', 'umbral_porcentaje') NOT NULL;


CREATE TABLE `cuentas` (
 `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
 `apellidos` varchar(100) DEFAULT NULL,
 `nombres` varchar(100) DEFAULT NULL,
 `correo` varchar(150) NOT NULL,
 `password` varchar(255) DEFAULT NULL,
 `google_uid` varchar(255) DEFAULT NULL,
 `foto` varchar(255) DEFAULT NULL,
 `proveedor` enum('local','google') NOT NULL DEFAULT 'local',
 `activo` tinyint(1) NOT NULL DEFAULT 1,
 `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
 `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
 PRIMARY KEY (`id`),
 UNIQUE KEY `uk_cuentas_correo` (`correo`),
 UNIQUE KEY `uk_cuentas_google_uid` (`google_uid`)
)


--2.240
-- Agrega alcances "Solo Tours" y "Solo Paquetes" al ENUM de promociones.
-- NOTA: las promociones creadas antes de este cambio con esos alcances quedaron
-- guardadas con alcance vacio (''); hay que editarlas y volver a guardarlas
-- despues de ejecutar este ALTER.
ALTER TABLE `promociones`
MODIFY COLUMN `alcance` ENUM('individual', 'pais', 'departamento', 'ciudad', 'tours', 'paquetes')
  NOT NULL DEFAULT 'individual'
  COMMENT 'Alcance del descuento';

--2.230
ALTER TABLE `promociones` ADD `visible` TINYINT NULL DEFAULT '0' COMMENT '0=no, 1=si' AFTER `ciudad`;

--2.220
ALTER TABLE `promociones` 
ADD COLUMN `alcance` ENUM('individual', 'pais', 'departamento', 'ciudad') 
  NOT NULL DEFAULT 'individual' 
  COMMENT 'Alcance del descuento' AFTER `imagen`,
ADD COLUMN `pais_id` INT DEFAULT 140 AFTER `alcance`,
ADD COLUMN `departamento` VARCHAR(100) DEFAULT NULL AFTER `pais_id`,
ADD COLUMN `ciudad` VARCHAR(100) DEFAULT NULL AFTER `departamento`;

--v. 2.6
CREATE TABLE promociones (
	id        INT PRIMARY KEY AUTO_INCREMENT,
	promocion    VARCHAR(100) NOT NULL,  -- ej: "Descuento Familiar", "Promo Verano"
	tipo      ENUM('porcentaje', 'monto', 'combo') NOT NULL,
	valor     DECIMAL(10,2) NOT NULL, -- ej: 15.00 (15%) o 30.00 (S/30)
	inicio        DATE,
	fin           DATE,
	imagen           varchar(255) null,
	activo              BOOLEAN DEFAULT TRUE
);


ALTER TABLE `descuentos`
ADD CONSTRAINT `fk_descuentos_tour` 
FOREIGN KEY (id_tour) REFERENCES tours(id); 
ALTER TABLE `pedidos` ADD `descuento` DECIMAL(10,2) NULL DEFAULT '0' AFTER `precMenor`;
ALTER TABLE `pedidos` ADD `tipo_descuento` ENUM('monto','porcentaje','combo') NOT NULL DEFAULT 'monto' AFTER `descuento`;

ALTER TABLE `descuentos` CHANGE `valor_descuento` `valor_descuento` VARCHAR(10) NOT NULL;
ALTER TABLE `promociones` CHANGE `valor` `valor` VARCHAR(10) NOT NULL;
ALTER TABLE `descuentos` CHANGE `tipo_descuento` `tipo_descuento` ENUM('porcentaje','monto','combo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL;
ALTER TABLE `descuentos` ADD `promocion_id` INT NOT NULL AFTER `id_tour`;

--v. 2.5
CREATE TABLE descuentos (
	id_descuento        INT PRIMARY KEY AUTO_INCREMENT,
	id_tour         INT NOT NULL,
	nombre_descuento    VARCHAR(100) NOT NULL,  -- ej: "Descuento Familiar", "Promo Verano"
	tipo_descuento      ENUM('porcentaje', 'monto') NOT NULL,
	valor_descuento     DECIMAL(10,2) NOT NULL, -- ej: 15.00 (15%) o 30.00 (S/30)
	fecha_inicio        DATE,
	fecha_fin           DATE,
	activo              BOOLEAN DEFAULT TRUE
);
ALTER TABLE `descuentos` CHANGE `id_descuento` `id` INT(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `descuentos`
ADD CONSTRAINT `fk_descuentos_tour` 
FOREIGN KEY (id_tour) REFERENCES tours(id); 
ALTER TABLE `pedidos` ADD `descuento` DECIMAL(10,2) NULL DEFAULT '0' AFTER `precMenor`;
ALTER TABLE `pedidos` ADD `tipo_descuento` ENUM('monto','porcentaje') NOT NULL DEFAULT 'monto' AFTER `descuento`;