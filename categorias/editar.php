<?php
require_once(__DIR__ . '/../config/db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = $_POST['category_id'];
    $descripcion = $_POST['descripcion'];

    // Actualizar categoría en la base de datos
    $sql = "UPDATE categorias SET descripcion = ? WHERE category_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$descripcion, $category_id]);

    // Redirigir al listado de categorías después de actualizar
    header("Location: listar.php");
    exit();
}

$category_id = $_GET['category_id'];
$sql = "SELECT * FROM categorias WHERE category_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$category_id]);
$categoria = $stmt->fetch();
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h2 class="text-center mb-4">Editar Categoría</h2>
                <form method="post" class="shadow-sm p-4 rounded border bg-white">
                    <input type="hidden" name="category_id" value="<?= $categoria['category_id'] ?>">

                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <input type="text" class="form-control" id="descripcion" name="descripcion" value="<?= $categoria['descripcion'] ?>" required>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Actualizar Categoría</button>
                        <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
