<?php
require_once(__DIR__ . '/../config/db.php');

if (isset($_GET['category_id'])) {
    $category_id = $_GET['category_id'];

    // Eliminar categoría de la base de datos
    $sql = "DELETE FROM categorias WHERE category_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$category_id]);

    // Verificar si la tabla categorías está vacía y reiniciar el contador de AUTO_INCREMENT
    $count = $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();

    // Si la tabla está vacía, reiniciar el contador de AUTO_INCREMENT a 1
    if ($count == 0) {
        $pdo->exec("ALTER TABLE categorias AUTO_INCREMENT = 1");
    }

    // Redirigir automáticamente al listado de categorías después de eliminar
    header("Location: listar.php");
    exit();
}
?>
