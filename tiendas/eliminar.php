<?php
require_once(__DIR__ . '/../config/db.php');

if (isset($_GET['store_id'])) {
    $store_id = $_GET['store_id'];

    // Obtener el estado actual de la tienda
    $sql_select = "SELECT is_active FROM stores WHERE store_id = ?";
    $stmt_select = $pdo->prepare($sql_select);
    $stmt_select->execute([$store_id]);
    $current_status = $stmt_select->fetchColumn();

    // Cambiar el estado (1 a 0, o 0 a 1)
    $new_status = ($current_status == 1) ? 0 : 1;

    // Actualizar el estado de la tienda
    $sql_update = "UPDATE stores SET is_active = ? WHERE store_id = ?";
    $stmt_update = $pdo->prepare($sql_update);
    $stmt_update->execute([$new_status, $store_id]);

    header("Location: listar.php");
    exit();
}
?>