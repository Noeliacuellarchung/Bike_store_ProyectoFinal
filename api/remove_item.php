<?php
require_once(__DIR__ . '/../config/db.php');
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');

$id = $_POST['id'] ?? null;
if ($id === null) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'id requerido']);
    exit();
}

$cart = $_SESSION['carrito'] ?? [];
if (isset($cart[$id])) {
    unset($cart[$id]);
    $_SESSION['carrito'] = $cart;
}

echo json_encode(['success' => true, 'count' => count($_SESSION['carrito'])]);
