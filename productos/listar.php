<?php
require_once(__DIR__ . '/../config/db.php');

// Verificar si se ha enviado un término de búsqueda
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Consulta SQL con filtro por descripción o ID, y JOIN con la tabla categorías para obtener el nombre
$sql = "SELECT p.product_id, p.product_name, p.price, p.discount, p.category_id, c.descripcion AS category_name, p.image
        FROM productos p
        LEFT JOIN categorias c ON p.category_id = c.category_id
        WHERE p.product_name LIKE ? OR CAST(p.product_id AS CHAR) LIKE ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(['%' . $search . '%', '%' . $search . '%']);
$productos = $stmt->fetchAll();
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Lista de Productos</h2>

        <!-- Formulario de búsqueda -->
        <form method="post" class="mb-4 d-flex justify-content-center align-items-center flex-wrap">
            <input type="text" class="form-control me-2 mb-2" name="search" placeholder="Buscar por nombre o ID" value="<?= htmlspecialchars($search) ?>" style="max-width: 350px;">
            <button class="btn btn-outline-primary me-2 mb-2" type="submit">Buscar</button>
            <a href="crear.php" class="btn btn-success me-2 mb-2">Crear Producto</a>
            <a href="../index.php" class="btn btn-secondary mb-2">Volver al Inicio</a> <!-- Botón Volver al Inicio -->
        </form>

        <!-- Tabla de productos con imágenes -->
        <div class="table-responsive">
            <table class="table table-bordered shadow-sm rounded">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Precio</th>
                        <th>Discount</th>
                        <th>Categoría</th>
                        <th>Imagen</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                        <tr>
                            <td><?= $producto['product_id'] ?></td>
                            <td><?= $producto['product_name'] ?></td>
                            <td><?= number_format($producto['price'], 2) ?> Bs</td>
                            <td><?= number_format($producto['discount'], 2) ?>%</td>
                            <td><?= $producto['category_name'] ?></td> <!-- Nombre de la categoría -->
                            <td>
                                <?php if (!empty($producto['image'])): ?>
                                    <img src="<?= $producto['image'] ?>" alt="Imagen de <?= $producto['product_name'] ?>" class="img-fluid" style="max-width: 100px;">
                                <?php else: ?>
                                    <span>No disponible</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="editar.php?product_id=<?= $producto['product_id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="eliminar.php?product_id=<?= $producto['product_id'] ?>" class="btn btn-danger btn-sm">Eliminar</a>
                                <a href="ver_stock.php?product_id=<?= $producto['product_id'] ?>" class="btn btn-info btn-sm mt-1">Ver Stock</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
