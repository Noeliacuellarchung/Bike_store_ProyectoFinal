<?php
require_once __DIR__ . '/../config/db.php';

// Estados esperados según pedidos.php
$expected = ['pendiente','procesando','enviado','entregado','cancelado'];

try {
    // Detectar columna primaria / id en orders
    $cols = [];
    $desc = $pdo->query("DESCRIBE orders");
    while ($c = $desc->fetch(PDO::FETCH_ASSOC)) $cols[] = $c['Field'];

    $idCandidates = ['id','order_id','pedido_id','orders_id'];
    $idCol = null;
    foreach ($idCandidates as $cand) {
        if (in_array($cand, $cols)) { $idCol = $cand; break; }
    }
    if (!$idCol) $idCol = $cols[0] ?? null; // fallback to first column

    $placeholders = implode(',', array_fill(0, count($expected), '?'));
    $sql = "SELECT {$idCol} as id, customer_id, user_id, fecha_creacion, estado FROM orders WHERE (estado IS NULL OR estado NOT IN ({$placeholders})) ORDER BY fecha_creacion DESC LIMIT 200";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($expected);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($rows) === 0) {
        echo "No se encontraron pedidos con estado nulo o desconocido.\n";
        exit(0);
    }

    echo "Pedidos con estado nulo o desconocido (máx 200):\n";
    foreach ($rows as $r) {
        echo "- id={$r['id']} | user=" . ($r['customer_id'] ?? $r['user_id'] ?? 'n/a') . " | fecha={$r['fecha_creacion']} | estado=" . var_export($r['estado'], true) . "\n";
    }

} catch (Exception $e) {
    echo "Error al consultar la base de datos: " . $e->getMessage() . "\n";
    exit(1);
}
