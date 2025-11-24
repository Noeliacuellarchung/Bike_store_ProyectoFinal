<?php
require_once(__DIR__ . '/../config/db.php');

header('Content-Type: application/json');

try {
    $stmt = $pdo->prepare("SELECT product_id as id, product_name as nombre, price as precio, discount FROM productos ORDER BY product_id ASC");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($products);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener los productos: ' . $e->getMessage()]);
}
