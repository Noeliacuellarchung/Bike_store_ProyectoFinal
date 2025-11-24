<?php
require_once(__DIR__ . '/../config/db.php');

if (isset($_GET['product_id'])) {
    $product_id = $_GET['product_id'];

    // Eliminar producto de la base de datos
    $sql = "DELETE FROM productos WHERE product_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_id]);

    // Verificar si la tabla productos está vacía y reiniciar el contador de AUTO_INCREMENT
    $count = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();

    // Si la tabla está vacía, reiniciar el contador de AUTO_INCREMENT a 1
    if ($count == 0) {
        $pdo->exec("ALTER TABLE productos AUTO_INCREMENT = 1");
    }

    // Redirigir automáticamente al listado de productos después de eliminar
    header("Location: listar.php");
    exit();
}
?>
