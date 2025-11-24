<?php
require_once(__DIR__ . '/../config/db.php');

// Validar que exista order_id en GET
$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : null;

if (!$order_id) {
    die("ID de pedido no proporcionado.");
}

// Obtener los detalles del pedido
$stmt = $pdo->prepare("
    SELECT o.*, u.usuario as nombre_usuario, u.email 
    FROM orders o 
    LEFT JOIN usuarios u ON o.user_id = u.user_id 
    WHERE o.order_id = ?
");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Si no se encuentra el pedido, mostrar error
if (!$order) {
    die("Pedido no encontrado.");
}

// Obtener los artículos del pedido con nombre de producto y descuento aplicado
$stmt_items = $pdo->prepare("
    SELECT oi.*, p.product_name, oi.quantity * oi.price * (1 - oi.discount / 100) AS subtotal 
    FROM order_items oi 
    JOIN productos p ON oi.product_id = p.product_id 
    WHERE oi.order_id = ?
");
$stmt_items->execute([$order_id]);
$order_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <div class="card">
        <div class="card-header">
            <h2>Detalles del Pedido #<?= htmlspecialchars($order['order_id']) ?></h2>
        </div>
        <div class="card-body">
            <form>
                <fieldset disabled>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="order_id" class="form-label">ID Pedido</label>
                            <input type="text" id="order_id" class="form-control" value="<?= htmlspecialchars($order['order_id']) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="order_date" class="form-label">Fecha</label>
                            <input type="text" id="order_date" class="form-control" value="<?= htmlspecialchars($order['order_date']) ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="user_name" class="form-label">Cliente</label>
                            <input type="text" id="user_name" class="form-control" value="<?= htmlspecialchars($order['nombre_usuario']) ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="user_email" class="form-label">Email</label>
                            <input type="text" id="user_email" class="form-control" value="<?= htmlspecialchars($order['email']) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="estado" class="form-label">Estado</label>
                        <input type="text" id="estado" class="form-control" value="<?= htmlspecialchars($order['estado']) ?>">
                    </div>
                </fieldset>

                <div class="card mt-4">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Productos en el Pedido</h3>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col" class="ps-4">Producto</th>
                                    <th scope="col">Cantidad</th>
                                    <th scope="col">Precio Unitario</th>
                                    <th scope="col">Descuento</th>
                                    <th scope="col" class="text-end pe-4">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_general = 0;
                                foreach ($order_items as $item): 
                                    $subtotal = $item['quantity'] * $item['price'];
                                    $total_descuento_item = $subtotal * (($item['discount'] ?? 0) / 100);
                                    $subtotal_con_descuento = $subtotal - $total_descuento_item;
                                    $total_general += $subtotal_con_descuento;
                                ?>
                                    <tr>
                                        <td class="ps-4"><?= htmlspecialchars($item['product_name']) ?></td>
                                        <td><?= htmlspecialchars($item['quantity']) ?></td>
                                        <td>$<?= number_format($item['price'], 2) ?></td>
                                        <td><?= htmlspecialchars($item['discount'] ?? 0) ?>%</td>
                                        <td class="text-end pe-4">$<?= number_format($subtotal_con_descuento, 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex justify-content-end">
                            <h4 class="mb-0">Total General: <span class="fw-bold">$<?= number_format($total_general, 2) ?></span></h4>
                        </div>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <a href="listar.php" class="btn btn-secondary">Volver al Listado</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once('../includes/footer.php'); ?>
