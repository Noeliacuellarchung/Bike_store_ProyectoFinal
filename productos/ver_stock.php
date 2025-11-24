<?php
require_once(__DIR__ . '/../config/db.php');

$product_id = $_GET['product_id'] ?? null;

if (!$product_id) {
    header("Location: listar.php");
    exit();
}

// Obtener los detalles del producto
$stmt_producto = $pdo->prepare("SELECT product_name FROM productos WHERE product_id = ?");
$stmt_producto->execute([$product_id]);
$producto = $stmt_producto->fetch();

if (!$producto) {
    echo "<div class='alert alert-danger'>Producto no encontrado.</div>";
    exit();
}

// Obtener stock del producto en todas las tiendas
$sql_stock = "SELECT t.store_name, s.quantity 
              FROM stores t
              LEFT JOIN stocks s ON t.store_id = s.store_id AND s.product_id = ?
              ORDER BY t.store_name";
$stmt_stock = $pdo->prepare($sql_stock);
$stmt_stock->execute([$product_id]);
$stocks_por_tienda = $stmt_stock->fetchAll();

?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Stock de <?= htmlspecialchars($producto['product_name']) ?> por Tienda</h2>

        <div class="table-responsive">
            <table class="table table-bordered shadow-sm rounded">
                <thead class="table-dark">
                    <tr>
                        <th>Tienda</th>
                        <th>Cantidad en Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stocks_por_tienda)): ?>
                        <tr>
                            <td colspan="2" class="text-center">No hay información de stock disponible para este producto.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stocks_por_tienda as $stock): ?>
                            <tr>
                                <td><?= htmlspecialchars($stock['store_name']) ?></td>
                                <td><?= (int)$stock['quantity'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <a href="listar.php" class="btn btn-secondary mt-3">Volver al Listado de Productos</a>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
