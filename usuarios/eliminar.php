<?php
require_once(__DIR__ . '/../config/db.php');

// Verificar si se ha recibido el ID del usuario a eliminar
if (isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];

    // Eliminar el usuario de la base de datos
    $sql = "DELETE FROM usuarios WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);

    // Reiniciar el contador de AUTO_INCREMENT para 'user_id'
    $sql = "ALTER TABLE usuarios AUTO_INCREMENT = 1";
    $pdo->query($sql);

    // Redirigir al listado de usuarios después de eliminar
    header("Location: listar.php");
    exit();
}
?>
