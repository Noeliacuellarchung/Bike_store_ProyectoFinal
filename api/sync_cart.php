<?php
require_once(__DIR__ . '/../config/db.php');

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');

// Permitir solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit();
}

$raw = file_get_contents('php://input');
if (empty($raw)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Sin datos']);
    exit();
}

$data = json_decode($raw, true);
if ($data === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'JSON inválido']);
    exit();
}

// Esperamos un objeto carrito: { id: { id, nombre, price, image, cantidad }, ... }
$cart = [];
foreach ($data as $key => $item) {
    // Sanitizar y validar
    $id = (string)($item['id'] ?? $key);
    $nombre = isset($item['nombre']) ? trim($item['nombre']) : '';
    $price = isset($item['price']) ? floatval($item['price']) : 0.0;
    $cantidad = isset($item['cantidad']) ? intval($item['cantidad']) : 0;
    $image = isset($item['image']) ? trim($item['image']) : '';

    if ($cantidad <= 0 || $price < 0) continue; // ignorar

    $cart[$id] = [
        'id' => $id,
        'nombre' => $nombre,
        'price' => $price,
        'image' => $image,
        'cantidad' => $cantidad
    ];
}

// Guardar en sesión
$_SESSION['carrito'] = $cart;

http_response_code(200);
echo json_encode(['success' => true, 'count' => count($cart)]);
