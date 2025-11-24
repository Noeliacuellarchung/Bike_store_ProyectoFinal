<?php
require_once(__DIR__ . '/../config/db.php');

// Obtener el ID del producto a editar
$product_id = $_GET['product_id'];

// Consultar el producto y el nombre de la categoría usando JOIN
$sql = "SELECT p.*, c.descripcion AS category_name FROM productos p 
        LEFT JOIN categorias c ON p.category_id = c.category_id 
        WHERE p.product_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    $discount = $_POST['discount'] ?? 0; // Nuevo campo de discount
    $category_id = $_POST['category_id'];
    $image = $_POST['current_image']; // Mantener la imagen actual por defecto

    // Verificar si se ha subido una nueva imagen
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        // Definir la carpeta de destino para las imágenes
        $uploadDirectory = __DIR__ . '/../uploads/';
        $imageName = basename($_FILES['image']['name']);
        $imagePath = $uploadDirectory . $imageName;

        // Mover el archivo cargado a la carpeta uploads/
        if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
            // Guardamos la ruta pública absoluta para que se resuelva correctamente desde cualquier script
            $image = '/bike_storev1/uploads/' . $imageName; // Nueva imagen
        } else {
            echo "<div class='alert alert-danger mt-3'>Error al cargar la imagen.</div>";
        }
    }

    // Actualizar el producto en la base de datos
    $sql = "UPDATE productos SET product_name = ?, price = ?, discount = ?, category_id = ?, image = ? WHERE product_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_name, $price, $discount, $category_id, $image, $product_id]);

    // Redirigir al listado de productos después de actualizar
    header("Location: listar.php");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Editar Producto</h2>

        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <form method="post" class="shadow-sm p-4 rounded border bg-white" enctype="multipart/form-data">
            <input type="hidden" name="current_image" value="<?= $product['image'] ?>">

            <div class="mb-3">
                <label for="product_name" class="form-label">Nombre del Producto</label>
                <input type="text" class="form-control" id="product_name" name="product_name" value="<?= $product['product_name'] ?>" required>
            </div>

            <div class="mb-3">
                <label for="price" class="form-label">Precio</label>
                <input type="number" class="form-control" id="price" name="price" value="<?= $product['price'] ?>" required>
            </div>

            <div class="mb-3">
                <label for="discount" class="form-label">Discount (%)</label>
                <input type="number" class="form-control" id="discount" name="discount" value="<?= $product['discount'] ?? 0 ?>" min="0" max="100" step="0.01" placeholder="Ej: 10 para 10%">
            </div>

            <div class="mb-3">
                <label for="category_id" class="form-label">Categoría</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <?php
                    // Obtener todas las categorías para el select
                    $categories = $pdo->query("SELECT * FROM categorias")->fetchAll();
                    foreach ($categories as $category):
                        $selected = ($product['category_id'] == $category['category_id']) ? 'selected' : '';
                    ?>
                        <option value="<?= $category['category_id'] ?>" <?= $selected ?>><?= $category['descripcion'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="image" class="form-label">Imagen del Producto</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
            </div>

            <!-- Mostrar imagen actual -->
            <div class="mb-3">
                <label class="form-label">Imagen Actual</label>
                <?php if (!empty($product['image'])): ?>
                    <img src="<?= $product['image'] ?>" alt="Imagen de <?= $product['product_name'] ?>" class="img-fluid product-thumb-lg" loading="lazy">
                <?php else: ?>
                    <img src="/bike_storev1/assets/images/placeholder.svg" alt="Sin imagen" class="img-fluid product-thumb-lg" loading="lazy">
                <?php endif; ?>
            </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Actualizar Producto</button>
                        <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
