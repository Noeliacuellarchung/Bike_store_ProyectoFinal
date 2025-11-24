<?php
require_once(__DIR__ . '/../config/db.php');

echo "<pre>";

try {
    // Caso 1: Usuario Admin sin búsqueda
    echo "--- Debugging as ADMIN ---\\n";
    $sql_admin = "SELECT 
                    o.order_id, 
                    o.order_date, 
                    o.estado,
                    o.cliente_nombre,
                    GROUP_CONCAT(p.product_name SEPARATOR ', ') as product_names, 
                    SUM(oi.quantity * oi.price * (1 - oi.discount / 100)) as total_discount 
                   FROM orders o 
                   LEFT JOIN order_items oi ON o.order_id = oi.order_id 
                   LEFT JOIN productos p ON oi.product_id = p.product_id
                   GROUP BY o.order_id
                   ORDER BY o.order_date DESC";
    
    $stmt_admin = $pdo->query($sql_admin);
    $pedidos_admin = $stmt_admin->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Admin query found " . count($pedidos_admin) . " orders.\\n";
    if (count($pedidos_admin) > 0) {
        echo "First order for admin:\\n";
        print_r($pedidos_admin[0]);
    }
    echo "\\n";

    // Caso 2: Simular un usuario no-admin
    echo "--- Debugging as NON-ADMIN User (user_id = 1) ---\\n";
    
    // Primero, veamos si la columna 'customer_id' existe.
    $clientCol = null;
    try {
        $stmt_cols = $pdo->query("DESCRIBE orders");
        $columns = $stmt_cols->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('customer_id', $columns)) {
            $clientCol = 'customer_id';
        } elseif (in_array('user_id', $columns)) {
            $clientCol = 'user_id';
        }
    } catch (Exception $e) {
        // Ignorar
    }

    if (!$clientCol) {
        echo "Neither 'customer_id' nor 'user_id' column found in 'orders' table.\\n";
        echo "This is likely the main problem for non-admin users.\\n";
    } else {
        echo "Found client column: '$clientCol'\\n";
        $userId = 1; // Simulamos un user_id
        $sql_user = "SELECT 
                        o.order_id,
                        o.".$clientCol." as client_id,
                        o.order_date, 
                        o.estado
                       FROM orders o 
                       WHERE o.".$clientCol." = ?";
        
        $stmt_user = $pdo->prepare($sql_user);
        $stmt_user->execute([$userId]);
        $pedidos_user = $stmt_user->fetchAll(PDO::FETCH_ASSOC);
        
        echo "Non-admin query for user_id=$userId found " . count($pedidos_user) . " orders.\\n";
        if (count($pedidos_user) > 0) {
            echo "Orders found:\\n";
            print_r($pedidos_user);
        }
    }

    echo "\\n--- Raw orders table data ---\\n";
    $raw_orders_stmt = $pdo->query("SELECT * FROM orders LIMIT 10");
    $raw_orders = $raw_orders_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Found " . count($raw_orders) . " raw orders.\\n";
    print_r($raw_orders);


} catch (Exception $e) {
    echo "An error occurred: " . $e->getMessage();
}

echo "</pre>";
?>
