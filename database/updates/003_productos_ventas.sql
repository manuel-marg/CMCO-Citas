-- =========================================================================
-- CMCO-Citas: Script de Actualización de Base de Datos
-- Archivo: 003_productos_ventas.sql
-- Propósito: Módulo de Productos (maní, velas, etc.) y registro de ventas
--            con control de stock y pagos mixtos (Forma 1 + Forma 2).
-- Seguridad: Idempotente (seguro de ejecutar sobre bases de datos en producción)
-- =========================================================================

USE `cmco_citas_db`;

-- 1. Catálogo de Productos
CREATE TABLE IF NOT EXISTS `productos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(120) NOT NULL,
    `descripcion` VARCHAR(255) NULL,
    `precio_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `costo_usd` DECIMAL(10,2) NULL,
    `stock` INT NOT NULL DEFAULT 0,
    `stock_minimo` INT NOT NULL DEFAULT 0,
    `activo` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_productos_nombre` (`nombre`),
    INDEX `idx_productos_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Ventas de Productos (con datos históricos del producto al momento de la venta)
CREATE TABLE IF NOT EXISTS `ventas_productos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `producto_id` INT NULL,
    `producto_nombre` VARCHAR(120) NOT NULL,
    `cantidad` INT NOT NULL DEFAULT 1,
    `precio_unitario_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `fecha` DATE NOT NULL,
    `tasa_bcv_aplicada` DECIMAL(12,4) NULL,
    `anulada` TINYINT(1) NOT NULL DEFAULT 0,
    `motivo_anulacion` VARCHAR(255) NULL,
    `nota` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_ventas_fecha` (`fecha`),
    INDEX `idx_ventas_producto` (`producto_id`),
    INDEX `idx_ventas_anulada` (`anulada`),
    CONSTRAINT `fk_ventas_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Pagos de Ventas (espejo de pagos_citas para pagos mixtos)
CREATE TABLE IF NOT EXISTS `pagos_ventas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `venta_id` INT NOT NULL,
    `numero_pago` TINYINT NOT NULL DEFAULT 1 COMMENT '1 para Forma 1, 2 para Forma 2',
    `forma_pago` VARCHAR(50) NOT NULL,
    `monto_usd` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `monto_bs` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    `tasa_cambio` DECIMAL(12,4) NOT NULL,
    `referencia` VARCHAR(100) NULL,
    `fecha_pago` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_pagos_ventas_venta` (`venta_id`),
    CONSTRAINT `fk_pagos_ventas_venta` FOREIGN KEY (`venta_id`) REFERENCES `ventas_productos`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
