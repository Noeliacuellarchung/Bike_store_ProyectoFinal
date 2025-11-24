<?php
require_once(__DIR__ . '/../config/db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    $discount = $_POST['discount'] ?? 0; // Nuevo campo para discount
    $category_id = $_POST['category_id'];
    $image = null;

    // Verificar si se ha subido una imagen
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        // Definir la carpeta de destino para las imágenes
        $uploadDirectory = __DIR__ . '/../uploads/'; // Aseguramos que sea la ruta correcta
        $imageName = basename($_FILES['image']['name']);
        $imagePath = $uploadDirectory . $imageName;

        // Mover el archivo cargado a la carpeta uploads/
        if (move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
            // Guardamos la ruta pública absoluta relativa al servidor (ajustar si el proyecto cambia de carpeta)
            $image = '/bike_storev1/uploads/' . $imageName;
        } else {
            echo "<div class='alert alert-danger mt-3'>Error al cargar la imagen.</div>";
        }
    }

    // Insertar el producto con la imagen y discount en la base de datos
    $sql = "INSERT INTO productos (product_name, price, discount, category_id, image) VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$product_name, $price, $discount, $category_id, $image]);

    // Redirigir al listado de productos después de crear
    header("Location: listar.php");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Crear Producto</h2>

        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <form method="post" class="shadow-sm p-4 rounded border bg-white" enctype="multipart/form-data">
            <div class="mb-3">
                <label for="product_name" class="form-label">Nombre del Producto</label>
                <input type="text" class="form-control" id="product_name" name="product_name" required>
            </div>

            <div class="mb-3">
                <label for="price" class="form-label">Precio</label>
                <input type="number" class="form-control" id="price" name="price" required>
            </div>

            <div class="mb-3">
                <label for="discount" class="form-label">Discount (%)</label>
                <input type="number" class="form-control" id="discount" name="discount" min="0" max="100" step="0.01" placeholder="Ej: 10 para 10%">
            </div>

            <div class="mb-3">
                <label for="category_id" class="form-label">Categoría</label>
                <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">-- Selecciona una categoría --</option>
                    <?php
                    // Obtener todas las categorías desde la BD
                    try {
                        $categories = $pdo->query("SELECT category_id, descripcion FROM categorias ORDER BY descripcion")->fetchAll();
                        foreach ($categories as $cat):
                    ?>
                        <option value="<?= $cat['category_id'] ?>"><?= htmlspecialchars($cat['descripcion']) ?></option>
                    <?php 
                        endforeach;
                    } catch (Exception $e) {
                        echo '<option value="">Error al cargar categorías</option>';
                    }
                    ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="image" class="form-label">Imagen del Producto</label>
                <input type="file" class="form-control" id="image" name="image" accept="image/*">
            </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-grow-1">Crear Producto</button>
                        <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
