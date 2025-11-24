<?php
require_once(__DIR__ . '/../config/db.php');

// Define el directorio de migraciones
$migrations_dir = __DIR__ . '/../migrations/';

// Obtiene la lista de archivos .sql en el directorio de migraciones
$migration_files = glob($migrations_dir . '*.sql');

if (empty($migration_files)) {
    echo "No hay migraciones para ejecutar.\n";
    exit(0);
}

// Función para registrar y verificar el estado de las migraciones
function get_executed_migrations($pdo) {
    try {
        $stmt = $pdo->query("SELECT filename FROM migrations");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        // Si la tabla no existe, la crea
        if (strpos($e->getMessage(), 'no such table') !== false || strpos($e->getMessage(), "doesn't exist") !== false) {
            $pdo->exec("CREATE TABLE migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                filename VARCHAR(255) NOT NULL,
                executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            return [];
        }
        throw $e;
    }
}

try {
    $executed_migrations = get_executed_migrations($pdo);

    foreach ($migration_files as $file) {
        $filename = basename($file);
        
        if (in_array($filename, $executed_migrations)) {
            echo "Migración ya ejecutada, omitiendo: $filename\n";
            continue;
        }

        echo "Ejecutando migración: $filename\n";
        
        // Lee el contenido del archivo SQL
        $sql = file_get_contents($file);
        
        if (empty(trim($sql))) {
            echo "Archivo de migración vacío, omitiendo: $filename\n";
            continue;
        }

        // Ejecuta la migración
        $pdo->exec($sql);

        // Registra la migración como ejecutada
        $stmt = $pdo->prepare("INSERT INTO migrations (filename) VALUES (?)");
        $stmt->execute([$filename]);

        echo "Migración completada: $filename\n";
    }

    echo "Todas las migraciones se han ejecutado exitosamente.\n";

} catch (PDOException $e) {
    echo "Error durante la migración: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
