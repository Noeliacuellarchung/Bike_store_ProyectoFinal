<?php
require_once(__DIR__ . '/../config/db.php');

// Verificar si se ha enviado un término de búsqueda
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Consulta SQL con filtro por nombre, apellido, email, teléfono o dirección
$sql = "SELECT * FROM customers WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ? OR street LIKE ? OR city LIKE ? OR state LIKE ?";
$stmt = $pdo->prepare($sql);
$stmt->execute(['%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
$customers = $stmt->fetchAll();
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Lista de Clientes</h2>

        <!-- Formulario de búsqueda y botones alineados -->
        <form method="post" class="mb-4 d-flex justify-content-between align-items-center flex-wrap">
            <!-- Campo de búsqueda con margen entre el input y el botón -->
            <div class="input-group mb-2" style="max-width: 350px;">
                <input type="text" class="form-control" name="search" placeholder="Buscar por nombre, email, teléfono, etc." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-primary ms-2" type="submit">Buscar</button> <!-- Espacio añadido con ms-2 -->
            </div>

            <!-- Botones alineados al costado del formulario, con márgenes ajustados -->
            <div class="d-flex mb-2">
                <a href="crear.php" class="btn btn-primary me-2">Agregar Cliente</a>
                <a href="../index.php" class="btn btn-secondary">Volver al Inicio</a>
            </div>
        </form>

        <!-- Tabla de clientes -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover shadow-sm rounded">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Imagen</th>
                        <th>Nombre</th>
                        <th>Apellido</th>
                        <th>Email</th>
                        <th>Teléfono</th>
                        <th>Dirección</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= $customer['customer_id'] ?></td>
                            <td>
                                <?php if ($customer['imagen']): ?>
                                    <img src="<?= htmlspecialchars($customer['imagen']) ?>" alt="Imagen del cliente" class="img-thumbnail" width="50">
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($customer['first_name']) ?></td>
                            <td><?= htmlspecialchars($customer['last_name']) ?></td>
                            <td><?= htmlspecialchars($customer['email']) ?></td>
                            <td><?= htmlspecialchars($customer['phone']) ?></td>
                            <td><?= htmlspecialchars($customer['street'] . ', ' . $customer['city'] . ', ' . $customer['state']) ?></td>
                            <td>
                                <a href="editar.php?customer_id=<?= $customer['customer_id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="eliminar.php?customer_id=<?= $customer['customer_id'] ?>" class="btn btn-danger btn-sm">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>