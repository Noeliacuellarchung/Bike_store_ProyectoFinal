<?php
// Datos de la base de datos
$host = 'localhost';     // Dirección del servidor
$db = 'bike_store';      // Nombre de la base de datos
$user = 'root';          // Usuario de la base de datos
$pass = '';              // Contraseña de la base de datos
$charset = 'utf8mb4';    

// Configuración de la cadena de conexión
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    
    $pdo = new PDO($dsn, $user, $pass);
    
   
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    
} catch (PDOException $e) {
    
    die("Error de conexión: " . $e->getMessage());
}
?>
