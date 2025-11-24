<?php
require_once(__DIR__ . '/../config/db.php');

// Verificar si se ha recibido el ID del cliente a eliminar
if (isset($_GET['customer_id'])) {
    $customer_id = $_GET['customer_id'];

    // Eliminar el cliente de la base de datos
    $sql = "DELETE FROM customers WHERE customer_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_id]);

    // Redirigir al listado de clientes después de eliminar
    header("Location: listar.php");
    exit();
}
?>