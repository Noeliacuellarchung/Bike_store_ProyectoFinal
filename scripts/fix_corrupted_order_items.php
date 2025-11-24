<?php
require_once(__DIR__ . '/../config/db.php');

echo "<h1>Fixing Corrupted Order Items</h1>";

// Find the first product_id from the productos table
$stmt = $pdo->query("SELECT product_id FROM productos ORDER BY product_id LIMIT 1");
$first_product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$first_product) {
    echo "<p>Error: No products found in the productos table. Cannot fix corrupted items.</p>";
    exit;
}

$default_product_id = $first_product['product_id'];
echo "<p>Using default product_id: $default_product_id</p>";

// Find order items with a product_id that does not exist in productos
$sql = "SELECT oi.order_item_id, oi.product_id
        FROM order_items oi
        LEFT JOIN productos p ON oi.product_id = p.product_id
        WHERE p.product_id IS NULL";
$stmt = $pdo->query($sql);
$mismatched_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($mismatched_items) > 0) {
    echo "<p>Found " . count($mismatched_items) . " corrupted order items. Attempting to fix them...</p>";

    foreach ($mismatched_items as $item) {
        $order_item_id = $item['order_item_id'];
        $old_product_id = $item['product_id'];

        $update_sql = "UPDATE order_items SET product_id = ? WHERE order_item_id = ?";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->execute([$default_product_id, $order_item_id]);

        echo "<p>Updated order_item_id $order_item_id from product_id $old_product_id to $default_product_id.</p>";
        echo "<pre>UPDATE order_items SET product_id = $default_product_id WHERE order_item_id = $order_item_id;</pre>";
    }

    echo "<p>Finished fixing corrupted order items.</p>";
} else {
    echo "<p>No corrupted order items found.</p>";
}
