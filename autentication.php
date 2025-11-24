<?php
session_start();
require_once('./config/db.php');

// Verificar si el formulario fue enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Consultar al usuario en la base de datos usando nombres de columnas consistentes
    $sql = "SELECT * FROM usuarios WHERE usuario = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user) {
        // Mapear posibles nombres de columna (compatibilidad con distintas versiones)
        $dbUserId = $user['user_id'] ?? $user['usuario_id'] ?? $user['id'] ?? null;
        $dbUsername = $user['usuario'] ?? $user['nombre_usuario'] ?? $user['username'] ?? null;
        $dbPassword = $user['password'] ?? $user['contrasena'] ?? $user['pass'] ?? null;
        $dbRole = $user['role'] ?? $user['rol'] ?? 'user';

        $authOk = false;
        if ($dbPassword !== null) {
            // Si la contraseña está hasheada (usando password_hash)
            if (password_verify($password, $dbPassword)) {
                $authOk = true;
            } else {
                
                if (hash_equals($dbPassword, $password)) {
                    $authOk = true;
                }
            }
        }

        if ($authOk) {
            $_SESSION['user_id'] = $dbUserId ?? $username;
            $_SESSION['username'] = $dbUsername ?? $username;
            $_SESSION['role'] = $dbRole;

            
            if (strtolower($dbRole) === 'admin') {
                header('Location: index.php');
            } else {
                header('Location: productos/listar.php');
            }
            exit();
        } else {
            $_SESSION['error_message'] = 'Credenciales incorrectas';
            header('Location: login.php');
            exit();
        }
    } else {
        $_SESSION['error_message'] = 'El nombre de usuario no existe';
        header('Location: login.php');
        exit();
    }
}
