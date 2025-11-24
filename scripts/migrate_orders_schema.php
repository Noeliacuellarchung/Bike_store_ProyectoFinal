<?php
// Script para asegurar que la tabla `orders` tenga las columnas esperadas
require_once(__DIR__ . '/../config/db.php');

try {
    $stmts = [
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_nombre VARCHAR(100) DEFAULT '' COMMENT 'Nombre del cliente'",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_email VARCHAR(100) DEFAULT ''",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_telefono VARCHAR(20) DEFAULT ''",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_direccion VARCHAR(255) DEFAULT ''",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS total DECIMAL(10,2) DEFAULT 0",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP",
        "ALTER TABLE orders ADD COLUMN IF NOT EXISTS estado VARCHAR(50) DEFAULT 'pendiente'"
    ];

    foreach ($stmts as $sql) {
        try {
            $pdo->exec($sql);
            echo "Executed: $sql\n";
        } catch (PDOException $e) {
            // Si la versión de MySQL no soporta IF NOT EXISTS en ADD COLUMN, intentamos agregar de forma segura
            if (strpos($e->getMessage(), 'Syntax error') !== false || strpos($e->getMessage(), 'You have an error') !== false) {
                // Intentar agregar sin IF NOT EXISTS envolviendo en comprobación
                // Obtener nombre de columna desde la sentencia
                if (preg_match('/ADD COLUMN IF NOT EXISTS\s+(\w+)/i', $sql, $m) || preg_match('/ADD COLUMN\s+(\w+)/i', $sql, $m2)) {
                    $col = $m[1] ?? ($m2[1] ?? null);
                    if ($col) {
                        $check = $pdo->prepare("SHOW COLUMNS FROM orders LIKE ?");
                        $check->execute([$col]);
                        $exists = $check->fetch(PDO::FETCH_ASSOC);
                        if (!$exists) {
                            // Rebuild statement without IF NOT EXISTS
                            $sql2 = str_replace('ADD COLUMN IF NOT EXISTS ', 'ADD COLUMN ', $sql);
                            $pdo->exec($sql2);
                            echo "Executed fallback: $sql2\n";
                        } else {
                            echo "Column $col already exists\n";
                        }
                    }
                }
            } else {
                echo "Skipped (error): " . $e->getMessage() . "\n";
            }
        }
    }

    echo "Migration finished.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Instrucciones: ejecutar desde PowerShell con `php scripts/migrate_orders_schema.php`
