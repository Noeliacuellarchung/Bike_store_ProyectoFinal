<?php
require_once __DIR__ . '/config/db.php';

$username = 'testuser';
$plainPassword = 'password123';
$email = 'testuser@example.com';
$role = 'user';

// Comprobar si ya existe
$sql = "SELECT * FROM usuarios WHERE usuario = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user) {
    echo "Usuario ya existe: <strong>" . htmlspecialchars($username) . "</strong>.\n";
    echo "Si quieres eliminarlo, borra la fila desde phpMyAdmin o ejecuta un DELETE en la tabla usuarios.";
    exit;
}

$hash = password_hash($plainPassword, PASSWORD_DEFAULT);
$insert = "INSERT INTO usuarios (usuario, password, email, role) VALUES (?, ?, ?, ?)";
$stmt = $pdo->prepare($insert);
try {
    $stmt->execute([$username, $hash, $email, $role]);
    echo "Usuario de prueba creado:\n";
    echo "Usuario: <strong>$username</strong><br>Contraseña: <strong>$plainPassword</strong><br>Rol: <strong>$role</strong>\n";
    echo "Accede a http://localhost/bike_storev1/login.php y prueba el login. Borra este archivo cuando termines.";
} catch (Exception $e) {
    echo "Error creando usuario: " . htmlspecialchars($e->getMessage());
}

?>
