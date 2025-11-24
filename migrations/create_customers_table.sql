-- Crear la tabla 'customers'
CREATE TABLE IF NOT EXISTS customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    imagen VARCHAR(255),
    phone VARCHAR(25),
    email VARCHAR(100) NOT NULL UNIQUE,
    street VARCHAR(255),
    city VARCHAR(100),
    state VARCHAR(100),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) COMMENT='Tabla para almacenar información de los clientes.';

-- Para ejecutar esta migración desde la terminal:
-- mysql -u root -p bike_store < migrations/create_customers_table.sql