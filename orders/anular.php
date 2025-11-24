<?php
require_once(__DIR__ . '/../config/db.php');

if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];
    $user_id = $_SESSION['user_id'] ?? null;
    $role = $_SESSION['role'] ?? null;

    try {
        // Verificar si el pedido existe y obtener sus datos
        $getOrder = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
        $getOrder->execute([$order_id]);
        $order = $getOrder->fetch();

        if (!$order) {
            header("Location: listar.php?error=pedido_no_encontrado");
            exit();
        }

        // Detectar columna de cliente
        $colsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'");
        $colsStmt->execute();
        $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
        $hasCustomer = in_array('customer_id', $cols);
        $hasUser = in_array('user_id', $cols);
        $clientCol = $hasCustomer ? 'customer_id' : ($hasUser ? 'user_id' : null);

        // Verificar permisos: admin puede anular cualquiera, user solo los suyos
        if (strtolower($role) !== 'admin' && $clientCol) {
            if ($order[$clientCol] != $user_id) {
                header("Location: listar.php?error=sin_permiso");
                exit();
            }
        }

        // Actualizar el estado del pedido a "Anulado"
        $sql = "UPDATE orders SET estado = 'Anulado' WHERE order_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$order_id]);

        // Redirigir al listado con mensaje de éxito
        header("Location: listar.php?mensaje=pedido_anulado&order_id=" . $order_id);
        exit();
    } catch (Exception $e) {
        header("Location: listar.php?error=" . urlencode($e->getMessage()));
        exit();
    }
} else {
    header("Location: listar.php?error=id_no_proporcionado");
    exit();
}
?>
