<?php
require_once(__DIR__ . '/../config/db.php');

// Obtener el ID del artículo a editar
$order_item_id = $_GET['order_item_id']; 

// Consultar el artículo específico desde la base de datos
$sql = "SELECT * FROM order_items WHERE order_item_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$order_item_id]);
$item = $stmt->fetch();

// Verificar si existe
if (!$item) {
    echo "Error: El artículo no existe.";
    exit();
}

// Verificar si el formulario ha sido enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $subtotal = $quantity * $price; 

    // Actualizar el artículo
    $sql = "UPDATE order_items 
            SET product_id = ?, quantity = ?, price = ?, subtotal = ?
            WHERE order_item_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_id, $quantity, $price, $subtotal, $order_item_id]);

    // Obtener el order_id
    $order_id = $_POST['order_id'];

    // Redirigir a listar_item.php
    header("Location: listar_item.php?order_id=$order_id");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center">Editar Artículo del Pedido</h2>

    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <form action="editar_item.php?order_item_id=<?= $item['order_item_id'] ?>&order_id=<?= $_GET['order_id'] ?>" method="POST" class="shadow-sm p-4 rounded border bg-white">

                <div class="mb-3">
                    <label class="form-label">ID del Producto</label>
                    <input type="number" class="form-control" name="product_id" value="<?= $item['product_id'] ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Cantidad</label>
                    <input type="number" class="form-control" name="quantity" value="<?= $item['quantity'] ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Precio</label>
                    <input type="number" class="form-control" step="0.01" name="price" value="<?= $item['price'] ?>" required>
                </div>

                <!-- Pasar order_id correctamente -->
                <input type="hidden" name="order_id" value="<?= $_GET['order_id'] ?>">

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Actualizar Artículo</button>
                    <a href="listar_item.php?order_id=<?= $_GET['order_id'] ?>" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
    

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
