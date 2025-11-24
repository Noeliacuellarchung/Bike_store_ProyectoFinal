<?php
require_once(__DIR__ . '/../config/db.php');

// Verificar si se ha enviado un término de búsqueda
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Consulta SQL con filtro por descripción o ID
$sql = "SELECT * FROM categorias WHERE descripcion LIKE ? OR CAST(category_id AS CHAR) LIKE ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(['%' . $search . '%', '%' . $search . '%']);
$categorias = $stmt->fetchAll();
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="text-center text-primary mb-4">Lista de Categorías</h2>

        <!-- Formulario de búsqueda -->
        <form method="post" class="d-flex justify-content-center align-items-center flex-wrap mb-4">
            <input type="text" class="form-control me-2 mb-2" name="search" placeholder="Buscar por descripción o ID" 
                value="<?= htmlspecialchars($search) ?>" style="max-width: 350px;">
            <button class="btn btn-outline-primary me-2 mb-2" type="submit">Buscar</button>
            <a href="crear.php" class="btn btn-success me-2 mb-2">Agregar Categoría</a>
            <a href="../index.php" class="btn btn-secondary mb-2">Volver al Inicio</a>
        </form>

        <!-- Tabla de categorías -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover shadow-sm rounded">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Descripción</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($categorias) > 0): ?>
                        <?php foreach ($categorias as $categoria): ?>
                            <tr>
                                <td><?= $categoria['category_id'] ?></td>
                                <td><?= htmlspecialchars($categoria['descripcion']) ?></td>
                                <td>
                                    <a href="editar.php?category_id=<?= $categoria['category_id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                                    <a href="eliminar.php?category_id=<?= $categoria['category_id'] ?>" class="btn btn-danger btn-sm">Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" class="text-center text-muted">No se encontraron categorías.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
