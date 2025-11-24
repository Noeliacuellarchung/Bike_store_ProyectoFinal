<?php
require_once(__DIR__ . '/../config/db.php');

// Validar que exista order_id en GET
if (!isset($_GET['order_id'])) {
    echo "Error: No se proporcionó el ID del pedido.";
    exit();
}

$order_id = $_GET['order_id'];

// Verificar si el pedido existe
$sql = "SELECT * FROM orders WHERE order_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    echo "Error: El ID del pedido no existe en la base de datos.";
    exit();
}

// Obtener todos los productos para el dropdown
$sql_productos = "SELECT product_id, product_name, price, discount FROM productos ORDER BY product_name";
$stmt_productos = $pdo->query($sql_productos);
$productos = $stmt_productos->fetchAll(PDO::FETCH_ASSOC);

// Si envían el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $discount = $_POST['discount'];
    
    // Calcular subtotal con descuento
    $subtotal = ($quantity * $price) * (1 - $discount / 100);

    // Insertar el artículo
    $sql = "INSERT INTO order_items (order_id, product_id, quantity, price, discount, subtotal)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$order_id, $product_id, $quantity, $price, $discount, $subtotal]);

    // Volver al listado de artículos
    header("Location: listar_item.php?order_id=$order_id");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center">Agregar Artículo al Pedido</h2>

    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <form action="crear_item.php?order_id=<?= $order_id ?>" method="POST" class="shadow-sm p-4 rounded border bg-white">

                <div class="mb-3">
                    <label class="form-label">Producto</label>
                    <select class="form-select" id="product_select" required>
                        <option value="">-- Selecciona un producto --</option>
                        <?php foreach ($productos as $producto): ?>
                            <option value="<?= $producto['product_id'] ?>" data-price="<?= $producto['price'] ?>" data-discount="<?= $producto['discount'] ?>">
                                <?= htmlspecialchars($producto['product_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="product_id" id="product_id">
                </div>

                <div class="mb-3">
                    <label class="form-label">Cantidad</label>
                    <input type="number" class="form-control" name="quantity" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Precio</label>
                    <input type="number" step="0.01" class="form-control" name="price" id="price" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Descuento (%)</label>
                    <input type="number" step="0.01" class="form-control" name="discount" id="discount" readonly>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1">Agregar Artículo</button>
                    <a href="listar_item.php?order_id=<?= $order_id ?>" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('product_select').addEventListener('change', function() {
    var selectedOption = this.options[this.selectedIndex];
    var price = selectedOption.getAttribute('data-price');
    var discount = selectedOption.getAttribute('data-discount');
    var productId = selectedOption.value;

    document.getElementById('price').value = price || '';
    document.getElementById('discount').value = discount || '';
    document.getElementById('product_id').value = productId || '';
});
</script>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
