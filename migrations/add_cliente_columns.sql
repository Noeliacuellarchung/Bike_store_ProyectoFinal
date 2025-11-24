-- Migration: añadir columnas cliente_* y fecha_creacion/total a la tabla orders
ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_nombre VARCHAR(100) DEFAULT '' COMMENT 'Nombre del cliente';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_email VARCHAR(100) DEFAULT '';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_telefono VARCHAR(20) DEFAULT '';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_direccion VARCHAR(255) DEFAULT '';
ALTER TABLE orders ADD COLUMN IF NOT EXISTS total DECIMAL(10,2) DEFAULT 0;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE orders ADD COLUMN IF NOT EXISTS estado VARCHAR(50) DEFAULT 'pendiente';

-- Ejecutar desde terminal:
-- mysql -u root -p bike_store < migrations/add_cliente_columns.sql
