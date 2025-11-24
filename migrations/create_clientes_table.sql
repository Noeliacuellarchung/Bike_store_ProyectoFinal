-- Crear la tabla 'clientes'
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telefono VARCHAR(20),
    direccion VARCHAR(255),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) COMMENT='Tabla para almacenar información de los clientes.';

-- Para ejecutar esta migración desde la terminal:
-- mysql -u root -p bike_store < migrations/create_clientes_table.sql
