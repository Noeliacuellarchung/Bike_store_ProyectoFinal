<?php
require_once(__DIR__ . '/../config/db.php');

// Obtener el store_id de la URL
$store_id = $_GET['store_id'];

// Consultar los datos de la tienda
$sql = "SELECT store_id, store_name, street, city, state, zip_code, phone, email, is_active, status FROM stores WHERE store_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$store_id]);
$store = $stmt->fetch();

// Si el formulario es enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger datos del formulario
    $store_name = $_POST['store_name'];
    $street = $_POST['street'];  // Cambiado de address a street
    $city = $_POST['city'];
    $state = $_POST['state'];
    $zip_code = $_POST['zip_code'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $status = $_POST['status'];
    $is_active = $_POST['is_active'];

    // Actualizar la tienda en la base de datos
    $sql = "UPDATE stores SET store_name = ?, street = ?, city = ?, state = ?, zip_code = ?, phone = ?, email = ?, status = ?, is_active = ? WHERE store_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$store_name, $street, $city, $state, $zip_code, $phone, $email, $status, $is_active, $store_id]);

    // Redirigir a la lista de tiendas
    header("Location: listar.php");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center text-primary">Editar Tienda</h2>

    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <form method="post" class="shadow-sm p-4 rounded border bg-white">
                <!-- Campo para el nombre de la tienda -->
                <div class="mb-3">
                    <label for="store_name" class="form-label">Nombre de la Tienda</label>
                    <input type="text" class="form-control" id="store_name" name="store_name" value="<?= htmlspecialchars($store['store_name']) ?>" required>
                </div>

                <!-- Campo para la dirección (ahora con 'street' en lugar de 'address') -->
                <div class="mb-3">
                    <label for="street" class="form-label">Dirección</label>
                    <input type="text" class="form-control" id="street" name="street" value="<?= htmlspecialchars($store['street']) ?>" required>
                </div>

                <!-- Campos para la ciudad, estado, y código postal -->
                <div class="mb-3">
                    <label for="city" class="form-label">Ciudad</label>
                    <input type="text" class="form-control" id="city" name="city" value="<?= htmlspecialchars($store['city']) ?>">
                </div>

                <div class="mb-3">
                    <label for="state" class="form-label">Estado/Provincia</label>
                    <input type="text" class="form-control" id="state" name="state" value="<?= htmlspecialchars($store['state']) ?>">
                </div>

                <div class="mb-3">
                    <label for="zip_code" class="form-label">Código Postal</label>
                    <input type="text" class="form-control" id="zip_code" name="zip_code" value="<?= htmlspecialchars($store['zip_code']) ?>">
                </div>

                <!-- Campos para teléfono y correo electrónico -->
                <div class="mb-3">
                    <label for="phone" class="form-label">Teléfono</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="<?= htmlspecialchars($store['phone']) ?>">
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($store['email']) ?>">
                </div>

                <!-- Selección de estado y activación -->
                <div class="mb-3">
                    <label for="status" class="form-label">Estado</label>
                    <select class="form-select" id="status" name="status">
                        <option value="activa" <?= ($store['status'] == 'activa') ? 'selected' : '' ?>>Activa</option>
                        <option value="anulada" <?= ($store['status'] == 'anulada') ? 'selected' : '' ?>>Anulada</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="is_active" class="form-label">¿Está activa?</label>
                    <select class="form-select" id="is_active" name="is_active">
                        <option value="1" <?= ($store['is_active'] == 1) ? 'selected' : '' ?>>Sí</option>
                        <option value="0" <?= ($store['is_active'] == 0) ? 'selected' : '' ?>>No</option>
                    </select>
                </div>

                <!-- Botones de acción -->
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Actualizar Tienda</button>
                    <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
