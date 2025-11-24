<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once(__DIR__ . '/../config/db.php');

if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_date = $_POST['order_date'];
    $estado = $_POST['estado'];

    // Detectar cuál columna existe para el cliente
    try {
        $colsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'");
        $colsStmt->execute();
        $cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
        
        $hasCustomer = in_array('customer_id', $cols);
        $hasUser = in_array('user_id', $cols);
        $clientCol = $hasCustomer ? 'customer_id' : ($hasUser ? 'user_id' : null);

        if (!$clientCol) {
            throw new Exception('No se encontró columna de cliente (customer_id o user_id)');
        }

        // Obtener el valor del cliente desde el formulario
        $client_value = $_POST[$clientCol] ?? $_POST['client_id'];
        
        // Determinar qué columnas insertar
        $insertCols = [$clientCol, 'order_date', 'estado'];
        $placeholders = ['?', '?', '?'];
        $values = [$client_value, $order_date, $estado];
        
        if (in_array('total_amount', $cols)) {
            $insertCols[] = 'total_amount';
            $placeholders[] = '?';
            $values[] = 0;
        }
        
        $sql = "INSERT INTO orders (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);

        // ID del pedido creado
        $order_id = $pdo->lastInsertId();

        // Verificar que se insertó correctamente
        $pk = null;
        try {
            $desc = $pdo->query("DESCRIBE orders");
            while ($r = $desc->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($r['Key']) && strtoupper($r['Key']) === 'PRI') {
                    $pk = $r['Field'];
                    break;
                }
            }
        } catch (Exception $e) {
            $pk = null;
        }
        if (!$pk) {
            // fallback a nombres comunes
            $pk = in_array('id', $cols) ? 'id' : (in_array('order_id', $cols) ? 'order_id' : (in_array('pedido_id', $cols) ? 'pedido_id' : null));
        }

        $newOrder = false;
        if ($pk) {
            $check = $pdo->prepare("SELECT * FROM orders WHERE {$pk} = ?");
            $check->execute([$order_id]);
            $newOrder = $check->fetch(PDO::FETCH_ASSOC);
        }

        if ($newOrder) {
            header("Location: listar.php?mensaje=pedido_creado&order_id=" . $order_id);
            exit();
        } else {
            echo "<div class='alert alert-warning'>El pedido no se pudo confirmar después de la inserción.</div>";
        }
    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Error al crear pedido: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// incluir header (plantilla con Bootstrap)
include_once('../includes/header.php');
?>

<?php
// Detectar cuál columna usar para el cliente
$colsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'");
$colsStmt->execute();
$cols = $colsStmt->fetchAll(PDO::FETCH_COLUMN);
$hasCustomer = in_array('customer_id', $cols);
$hasUser = in_array('user_id', $cols);
$clientCol = $hasCustomer ? 'customer_id' : ($hasUser ? 'user_id' : 'client_id');
$clientLabel = $clientCol === 'customer_id' ? 'Cliente' : 'Usuario';

// Obtener la lista de clientes para el dropdown
$customers = [];
if ($hasCustomer) {
    try {
        $customerStmt = $pdo->query("SELECT customer_id, first_name, last_name FROM customers ORDER BY first_name, last_name");
        $customers = $customerStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        // Manejar error si la tabla 'customers' no existe, aunque para este caso es necesaria
        echo "<div class='alert alert-danger'>Error al cargar la lista de clientes.</div>";
    }
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="card-title text-center mb-4">Crear Nuevo Pedido</h2>

                    <form method="POST" class="g-3">
                        <!-- Campo para seleccionar el Cliente -->
                        <div class="mb-3">
                            <label class="form-label"><?= $clientLabel ?></label>
                            <select name="<?= $clientCol ?>" class="form-select" required>
                                <option value="">Seleccione un cliente</option>
                                <?php foreach ($customers as $customer): ?>
                                    <option value="<?= htmlspecialchars($customer['customer_id']) ?>">
                                        <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Campo para la fecha del pedido -->
                        <div class="mb-3">
                            <label class="form-label">Fecha del Pedido</label>
                            <input type="date" name="order_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <!-- Campo para el estado del pedido -->
                        <div class="mb-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="estado" required>
                                <option value="Pendiente">Pendiente</option>
                                <option value="Enviado">Enviado</option>
                                <option value="Entregado">Entregado</option>
                            </select>
                        </div>

                        <!-- Selección de Producto -->
                        <div class="mb-3">
                            <label for="producto_id" class="form-label">Producto</label>
                            <select class="form-select" id="producto_id" name="producto_id" required>
                                <option value="">Seleccione un producto</option>
                                <!-- Aquí se cargarán los productos dinámicamente con JavaScript -->
                            </select>
                        </div>

                        <!-- Nombre del Producto -->
                        <div class="mb-3">
                            <label for="producto_nombre" class="form-label">Nombre del Producto</label>
                            <input type="text" id="producto_nombre" class="form-control" readonly>
                        </div>

                        <!-- Descuento del Producto -->
                        <div class="mb-3">
                            <label for="descuento" class="form-label">Descuento (%)</label>
                            <input type="text" id="descuento" class="form-control" readonly>
                        </div>

                        <!-- Botones -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-grow-1">Crear Pedido</button>
                            <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Cuando la página cargue, obtener los productos y manejarlos
document.addEventListener('DOMContentLoaded', function() {
    const productoSelect = document.getElementById('producto_id');
    const productoNombreInput = document.getElementById('producto_nombre');
    const descuentoInput = document.getElementById('descuento');

    let products = [];

    // Cargar los productos desde la API
    fetch('../api/get_products.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            products = data;
            products.forEach(product => {
                const option = document.createElement('option');
                option.value = product.id;
                option.textContent = product.nombre;
                option.dataset.discount = product.discount || 0;
                option.dataset.nombre = product.nombre;
                productoSelect.appendChild(option);
            });
        })
        .catch(error => {
            console.error('Error fetching products:', error);
        });

    productoSelect.addEventListener('change', function(e) {
        const selectedOption = e.target.options[e.target.selectedIndex];
        if (selectedOption.value) {
            productoNombreInput.value = selectedOption.dataset.nombre;
            descuentoInput.value = selectedOption.dataset.discount;
        } else {
            productoNombreInput.value = '';
            descuentoInput.value = '';
        }
    });
});
</script>

<?php
// incluir footer
include_once('../includes/footer.php');
?>
