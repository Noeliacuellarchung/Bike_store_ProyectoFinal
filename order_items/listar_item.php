<?php
require_once(__DIR__ . '/../config/db.php');

// Validar que exista order_id en GET
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;

// Si vino order_id, consultar el pedido
if ($order_id) {

    // Verificar si existe el pedido
    $sql = "SELECT * FROM orders WHERE order_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if ($order) {
        // Obtener los artículos con el nombre del producto y el descuento aplicado
        $sql = "SELECT oi.*, p.product_name, oi.quantity * oi.price * (1 - oi.discount / 100) AS subtotal 
                FROM order_items oi
                JOIN productos p ON oi.product_id = p.product_id
                WHERE oi.order_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$order_id]);
        $order_items = $stmt->fetchAll();
    } else {
        $order = null;
        $order_items = [];
    }

} else {
    $order = null;
    $order_items = [];
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="text-center mb-4">
        <?= $order_id ? "Productos del Pedido #$order_id" : "Artículos del Pedido" ?>
    </h2>

    <?php if (!$order_id): ?>
        <div class="alert alert-info text-center">
            Selecciona un pedido para ver sus artículos.
        </div>
        <div class="text-center">
            <a href="../orders/listar.php" class="btn btn-primary">Ir a Pedidos</a>
        </div>

    <?php elseif (!$order): ?>
        <div class="alert alert-warning text-center">
            El pedido con ID <?= $order_id ?> no existe.
        </div>
        <div class="text-center">
            <a href="../orders/listar.php" class="btn btn-primary">Volver</a>
        </div>

    <?php else: ?>

        <?php if (empty($order_items)): ?>
            <div class="alert alert-info text-center">
                Este pedido no tiene artículos aún.
            </div>
        <?php else: ?>

            <table class="table table-bordered table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Descuento (%)</th>
                        <th>Subtotal</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['product_name']) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td><?= $item['price'] ?></td>
                            <td><?= $item['discount'] ?></td>
                            <td><?= number_format($item['subtotal'], 2) ?></td>
                            <td>
                                <a href="editar_item.php?order_item_id=<?= $item['order_item_id'] ?>&order_id=<?= $order_id ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="eliminar_item.php?order_item_id=<?= $item['order_item_id'] ?>&order_id=<?= $order_id ?>" class="btn btn-danger btn-sm">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php endif; ?>

        <div class="d-flex justify-content-between mt-4">
            <a href="crear_item.php?order_id=<?= $order_id ?>" class="btn btn-primary">Agregar Artículo</a>
            <a href="../orders/listar.php" class="btn btn-secondary">Volver a Pedidos</a>
        </div>

    <?php endif; ?>

</div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
