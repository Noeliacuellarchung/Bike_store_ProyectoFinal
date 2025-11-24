-- Script para actualizar la tabla productos con nuevas columnas

ALTER TABLE productos ADD COLUMN IF NOT EXISTS discount DECIMAL(5,2) DEFAULT 0 COMMENT 'Porcentaje de descuento (0-100)';
ALTER TABLE productos ADD COLUMN IF NOT EXISTS modelo VARCHAR(100) COMMENT 'Año/Modelo del producto';
ALTER TABLE productos ADD COLUMN IF NOT EXISTS destacado TINYINT DEFAULT 0 COMMENT '1 si es producto destacado para carrusel';
ALTER TABLE productos ADD COLUMN IF NOT EXISTS mas_vendidos TINYINT DEFAULT 0 COMMENT '1 si es producto más vendido';

-- Opcional: Actualizar columna estado en orders si no existe
ALTER TABLE orders ADD COLUMN IF NOT EXISTS metodo_pago VARCHAR(50) COMMENT 'Método de pago: transferencia, wallet_qr, debito, efectivo';

-- Añadir columna de descuento a order_items
ALTER TABLE order_items ADD COLUMN IF NOT EXISTS discount DECIMAL(5,2) DEFAULT 0 COMMENT 'Descuento aplicado al item';

-- Ver estructura
SHOW COLUMNS FROM productos;
SHOW COLUMNS FROM orders;
SHOW COLUMNS FROM order_items;
