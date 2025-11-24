<?php
require_once(__DIR__ . '/../config/db.php');

if (!isset($_GET['order_item_id']) || !isset($_GET['order_id'])) {
    echo "Parámetros incompletos.";
    exit();
}

$order_item_id = $_GET['order_item_id'];
$order_id = $_GET['order_id'];

// Eliminar el artículo
$sql = "DELETE FROM order_items WHERE order_item_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$order_item_id]);

// Redirigir al listado de artículos del pedido
header("Location: listar_item.php?order_id=$order_id");
exit();
?>
