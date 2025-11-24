<?php
require_once(__DIR__ . '/../config/db.php');
if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');

$sessionCart = $_SESSION['carrito'] ?? [];
echo json_encode(['session_cart' => $sessionCart]);
