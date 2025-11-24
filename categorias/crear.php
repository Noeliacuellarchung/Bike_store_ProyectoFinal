<?php
require_once(__DIR__ . '/../config/db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $descripcion = $_POST['descripcion'];

    // Insertar nueva categoría en la base de datos
    $sql = "INSERT INTO categorias (descripcion) VALUES (?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$descripcion]);

    // Redirigir automáticamente al listado de categorías después de crear
    header("Location: listar.php");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <h2 class="text-center mb-4">Crear Categoría</h2>
                <form method="post" class="shadow-sm p-4 rounded border bg-white">
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <input type="text" class="form-control" id="descripcion" name="descripcion" required>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-grow-1">Crear Categoría</button>
                        <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
