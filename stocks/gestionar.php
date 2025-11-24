<?php
require_once(__DIR__ . '/../config/db.php');

$store_id = $_GET['store_id'] ?? null;

if (!$store_id) {
    header("Location: ../tiendas/listar.php");
    exit();
}

// Obtener detalles de la tienda
$stmt_store = $pdo->prepare("SELECT store_name FROM stores WHERE store_id = ?");
$stmt_store->execute([$store_id]);
$store = $stmt_store->fetch();

if (!$store) {
    echo "<div class='alert alert-danger'>Tienda no encontrada.</div>";
    exit();
}

// Procesar actualización de stock
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['stock'] as $product_id => $quantity) {
        $quantity = max(0, (int)$quantity); // Asegurarse de que la cantidad no sea negativa

        // Verificar si ya existe una entrada para este producto y tienda
        $stmt_check = $pdo->prepare("SELECT * FROM stocks WHERE store_id = ? AND product_id = ?");
        $stmt_check->execute([$store_id, $product_id]);
        $existing_stock = $stmt_check->fetch();

        if ($existing_stock) {
            // Actualizar stock existente
            $stmt_update = $pdo->prepare("UPDATE stocks SET quantity = ? WHERE stock_id = ?");
            $stmt_update->execute([$quantity, $existing_stock['stock_id']]);
        } else {
            // Insertar nuevo stock
            $stmt_insert = $pdo->prepare("INSERT INTO stocks (store_id, product_id, quantity) VALUES (?, ?, ?)");
            $stmt_insert->execute([$store_id, $product_id, $quantity]);
        }
    }
    header("Location: gestionar.php?store_id=" . $store_id . "&success=true");
    exit();
}

// Obtener todos los productos
$productos = $pdo->query("SELECT product_id, product_name FROM productos ORDER BY product_name")->fetchAll();

// Obtener el stock actual de cada producto para esta tienda
$current_stocks = [];
$stmt_stocks = $pdo->prepare("SELECT product_id, quantity FROM stocks WHERE store_id = ?");
$stmt_stocks->execute([$store_id]);
foreach ($stmt_stocks->fetchAll() as $stock) {
    $current_stocks[$stock['product_id']] = $stock['quantity'];
}

?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Gestionar Stock para <?= htmlspecialchars($store['store_name']) ?></h2>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Stock actualizado correctamente.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form method="post" class="shadow-sm p-4 rounded border bg-white">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-dark">
                        <tr>
                            <th>Producto</th>
                            <th>Stock Actual</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($productos)): ?>
                            <tr>
                                <td colspan="2" class="text-center">No hay productos disponibles.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($productos as $producto): ?>
                                <tr>
                                    <td><?= htmlspecialchars($producto['product_name']) ?></td>
                                    <td>
                                        <input type="number" name="stock[<?= $producto['product_id'] ?>]" 
                                               value="<?= $current_stocks[$producto['product_id']] ?? 0 ?>" 
                                               min="0" class="form-control" style="width: 100px;">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary flex-grow-1">Guardar Stock</button>
                <a href="../tiendas/listar.php" class="btn btn-secondary">Volver a Tiendas</a>
            </div>
        </form>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
