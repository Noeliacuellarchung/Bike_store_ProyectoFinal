<?php
require_once(__DIR__ . '/../config/db.php');
if (session_status() === PHP_SESSION_NONE) session_start();

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    header("Location: listar.php?error=ID de pedido no válido");
    exit();
}

// Procesar el formulario POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id_post = $_POST['order_id'] ?? 0;
    $action = $_POST['action'] ?? '';

    // Acción: Actualizar Estado y/o Añadir Producto
    if ($action === 'update_order') {
        // Actualizar estado
        $estado = $_POST['estado'] ?? 'Pendiente';
        $sql_update = "UPDATE orders SET estado = ? WHERE order_id = ?";
        $stmt_update = $pdo->prepare($sql_update);
        $stmt_update->execute([$estado, $order_id_post]);

        // Añadir producto si se ha seleccionado uno
        if (!empty($_POST['product_to_add']) && !empty($_POST['quantity_to_add'])) {
            $product_id = (int)$_POST['product_to_add'];
            $quantity = (int)$_POST['quantity_to_add'];

            $product_stmt = $pdo->prepare("SELECT price, discount FROM productos WHERE product_id = ?");
            $product_stmt->execute([$product_id]);
            $product = $product_stmt->fetch(PDO::FETCH_ASSOC);

            if ($product && $quantity > 0) {
                $sql_insert = "INSERT INTO order_items (order_id, product_id, quantity, price, discount) VALUES (?, ?, ?, ?, ?)";
                $stmt_insert = $pdo->prepare($sql_insert);
                $stmt_insert->execute([$order_id_post, $product_id, $quantity, $product['price'], $product['discount'] ?? 0]);
            }
        }
    }
    
    // Acción: Eliminar Item
    if ($action === 'delete_item' && !empty($_POST['item_id'])) {
        $item_id_to_delete = (int)$_POST['item_id'];
        // Cambié 'item_id' por 'order_item_id' ya que esa es la columna correcta
        $sql_delete = "DELETE FROM order_items WHERE order_item_id = ? AND order_id = ?"; // Corregido el nombre de la columna
        $stmt_delete = $pdo->prepare($sql_delete);
        $stmt_delete->execute([$item_id_to_delete, $order_id_post]);
    }

    header("Location: editar.php?order_id=" . $order_id_post . "&mensaje=Acción completada");
    exit();
}

// Consultas GET para mostrar la página
$sql_order = "SELECT o.*, c.first_name, c.last_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.customer_id WHERE o.order_id = ?";
$stmt_order = $pdo->prepare($sql_order);
$stmt_order->execute([$order_id]);
$order = $stmt_order->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: listar.php?error=Pedido no encontrado");
    exit();
}

$sql_items = "SELECT oi.*, p.product_name FROM order_items oi JOIN productos p ON oi.product_id = p.product_id WHERE oi.order_id = ?";
$stmt_items = $pdo->prepare($sql_items);
$stmt_items->execute([$order_id]);
$order_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

$products_stmt = $pdo->query("SELECT product_id, product_name, price FROM productos ORDER BY product_name");
$all_products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);

include_once('../includes/header.php');
?>

<div class="container mt-5 mb-5">
    <h2 class="mb-4 text-center">Editar Pedido #<?= htmlspecialchars($order['order_id']) ?></h2>

    <?php if (isset($_GET['mensaje'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            ✓ <?= htmlspecialchars($_GET['mensaje']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Formulario Principal para Actualizar y Añadir -->
    <form method="POST">
        <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
        
        <!-- Información del Pedido -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Información General</h5>
                <p><strong>Cliente:</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?></p>
                <p><strong>Fecha:</strong> <?= htmlspecialchars($order['order_date']) ?></p>
                <div class="mb-3">
                    <label for="estado" class="form-label"><strong>Estado del Pedido</strong></label>
                    <select class="form-select" id="estado" name="estado" required>
                        <option value="Pendiente" <?= $order['estado'] == 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                        <option value="Enviado" <?= $order['estado'] == 'Enviado' ? 'selected' : '' ?>>Enviado</option>
                        <option value="Entregado" <?= $order['estado'] == 'Entregado' ? 'selected' : '' ?>>Entregado</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Items del Pedido -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Productos en el Pedido</h5>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Precio Unitario</th>
                                <th>Descuento</th>
                                <th>Subtotal</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $totalGeneral = 0;
                            if (!empty($order_items)) {
                                foreach ($order_items as $item):
                                    $subtotal = $item['quantity'] * $item['price'] * (1 - $item['discount'] / 100);
                                    $totalGeneral += $subtotal;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($item['product_name']) ?></td>
                                <td><?= htmlspecialchars($item['quantity']) ?></td>
                                <td><?= number_format($item['price'], 2) ?> Bs</td>
                                <td><?= htmlspecialchars($item['discount']) ?>%</td>
                                <td><?= number_format($subtotal, 2) ?> Bs</td>
                                <td>
                                    <!-- Formulario separado para cada botón de eliminar -->
                                    <form method="POST" onsubmit="return confirm('¿Está seguro de eliminar este producto del pedido?');">
                                        <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['order_id']) ?>">
                                        <input type="hidden" name="item_id" value="<?= $item['order_item_id'] ?>"> <!-- Usando 'order_item_id' aquí -->
                                        <button type="submit" name="action" value="delete_item" class="btn btn-danger btn-sm">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                            <?php 
                                endforeach;
                            } else {
                                echo '<tr><td colspan="6" class="text-center text-muted">No hay productos en este pedido.</td></tr>';
                            }
                            ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Total General:</th>
                                <th colspan="2"><?= number_format($totalGeneral, 2) ?> Bs</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Añadir Producto al Pedido (dentro del form principal) -->
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <h5 class="card-title">Añadir Producto</h5>
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="product_to_add" class="form-label">Producto</label>
                        <select class="form-select" name="product_to_add">
                            <option value="">No añadir producto</option>
                            <?php foreach ($all_products as $product): ?>
                                <option value="<?= $product['product_id'] ?>"><?= htmlspecialchars($product['product_name']) ?> (<?= number_format($product['price'], 2) ?> Bs)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="quantity_to_add" class="form-label">Cantidad</label>
                        <input type="number" class="form-control" name="quantity_to_add" min="1" value="1">
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Botones de Acción Principal -->
        <div class="mt-4 text-center d-flex justify-content-center gap-3">
            <button type="submit" name="action" value="update_order" class="btn btn-primary">Guardar Cambios y/o Añadir</button>
            <a href="listar.php" class="btn btn-secondary">Volver al Listado</a>
        </div>
    </form>
</div>

<?php include_once('../includes/footer.php'); ?>
