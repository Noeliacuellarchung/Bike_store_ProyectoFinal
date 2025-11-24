<?php
// Ejecutar migración de columnas en la tabla orders desde el navegador (LOCALHOST ONLY)
require_once(__DIR__ . '/../config/db.php');
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// Restringir ejecución sólo desde localhost por seguridad
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1', 'localhost'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acceso denegado. Este endpoint sólo puede ejecutarse desde localhost.']);
    exit();
}

$stmts = [
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_nombre VARCHAR(100) DEFAULT '' COMMENT 'Nombre del cliente'",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_email VARCHAR(100) DEFAULT ''",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_telefono VARCHAR(20) DEFAULT ''",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS cliente_direccion VARCHAR(255) DEFAULT ''",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS total DECIMAL(10,2) DEFAULT 0",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS estado VARCHAR(50) DEFAULT 'pendiente'",
    "ALTER TABLE orders ADD COLUMN IF NOT EXISTS metodo_pago VARCHAR(50) COMMENT 'Método de pago'"
];

$results = [];
foreach ($stmts as $sql) {
    try {
        $pdo->exec($sql);
        $results[] = ['sql' => $sql, 'status' => 'ok'];
    } catch (PDOException $e) {
        // Fallback simple: intentar agregar la columna sin IF NOT EXISTS
        if (preg_match('/ADD COLUMN IF NOT EXISTS\s+(\w+)/i', $sql, $m) || preg_match('/ADD COLUMN\s+(\w+)/i', $sql, $m2)) {
            $col = $m[1] ?? ($m2[1] ?? null);
            if ($col) {
                $check = $pdo->prepare("SHOW COLUMNS FROM orders LIKE ?");
                $check->execute([$col]);
                $exists = $check->fetch(PDO::FETCH_ASSOC);
                if (!$exists) {
                    $sql2 = str_replace('ADD COLUMN IF NOT EXISTS ', 'ADD COLUMN ', $sql);
                    try {
                        $pdo->exec($sql2);
                        $results[] = ['sql' => $sql2, 'status' => 'ok_fallback'];
                    } catch (PDOException $e2) {
                        $results[] = ['sql' => $sql, 'status' => 'error', 'error' => $e2->getMessage()];
                    }
                } else {
                    $results[] = ['sql' => $sql, 'status' => 'already_exists'];
                }
            } else {
                $results[] = ['sql' => $sql, 'status' => 'error', 'error' => $e->getMessage()];
            }
        } else {
            $results[] = ['sql' => $sql, 'status' => 'error', 'error' => $e->getMessage()];
        }
    }
}

echo json_encode(['success' => true, 'results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
