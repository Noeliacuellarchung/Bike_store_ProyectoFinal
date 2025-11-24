<?php
require_once(__DIR__ . '/../config/db.php');

$search = isset($_POST['search']) ? $_POST['search'] : '';

// Consulta para obtener las tiendas
$sql = "SELECT store_id, store_name, street, city, state, zip_code, status, is_active
        FROM stores
        WHERE store_name LIKE ? OR CAST(store_id AS CHAR) LIKE ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(['%' . $search . '%', '%' . $search . '%']);
$stores = $stmt->fetchAll();
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center text-primary">Lista de Tiendas</h2>

    <form method="post" class="mb-4 d-flex justify-content-center align-items-center flex-wrap">
        <input type="text" class="form-control me-2 mb-2" name="search" placeholder="Buscar por nombre o ID" value="<?= htmlspecialchars($search) ?>" style="max-width: 350px;">
        <button class="btn btn-outline-primary me-2 mb-2" type="submit">Buscar</button>
        <a href="crear.php" class="btn btn-success me-2 mb-2">Crear Tienda</a>
        <a href="../index.php" class="btn btn-secondary mb-2">Volver al Inicio</a>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered shadow-sm rounded">
            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Dirección</th>
                    <th>Ciudad</th>
                    <th>Estado</th>
                    <th>Código Postal</th>
                    <th>Estado de Tienda</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stores as $store): ?>
                    <tr>
                        <td><?= $store['store_id'] ?></td>
                        <td><?= $store['store_name'] ?></td>
                        <td><?= $store['street'] ?></td>
                        <td><?= $store['city'] ?></td>
                        <td><?= $store['state'] ?></td>
                        <td><?= $store['zip_code'] ?></td>
                        <td><?= $store['is_active'] ? 'Activa' : 'Inactiva' ?></td>
                        <td>
                            <a href="editar.php?store_id=<?= $store['store_id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                            <a href="eliminar.php?store_id=<?= $store['store_id'] ?>" class="btn <?= $store['is_active'] ? 'btn-danger' : 'btn-success' ?> btn-sm">
                                <?= $store['is_active'] ? 'Anular' : 'Activar' ?>
                            </a>
                            <a href="../stocks/gestionar.php?store_id=<?= $store['store_id'] ?>" class="btn btn-info btn-sm">Gestionar Stock</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
