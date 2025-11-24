<?php
require_once(__DIR__ . '/../config/db.php');

// Si se envía el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recoger datos del formulario
    $store_name = $_POST['store_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $street = $_POST['street'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $zip_code = $_POST['zip_code'];
    $status = $_POST['status'];
    $is_active = $_POST['is_active']; 

    // Consulta para insertar la tienda
    $sql = "INSERT INTO stores (store_name, phone, email, street, city, state, zip_code, status, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$store_name, $phone, $email, $street, $city, $state, $zip_code, $status, $is_active]);

    // Redirigir a la lista de tiendas
    header("Location: listar.php");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center text-primary">Crear Tienda</h2>

    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <form method="post" class="shadow-sm p-4 rounded border bg-white">
                <div class="mb-3">
                    <label for="store_name" class="form-label">Nombre de la Tienda</label>
                    <input type="text" class="form-control" id="store_name" name="store_name" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Teléfono</label>
                    <input type="text" class="form-control" id="phone" name="phone" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>

                <div class="mb-3">
                    <label for="street" class="form-label">Dirección</label>
                    <input type="text" class="form-control" id="street" name="street" required>
                </div>

                <div class="mb-3">
                    <label for="city" class="form-label">Ciudad</label>
                    <input type="text" class="form-control" id="city" name="city">
                </div>

                <div class="mb-3">
                    <label for="state" class="form-label">Estado/Provincia</label>
                    <input type="text" class="form-control" id="state" name="state">
                </div>

                <div class="mb-3">
                    <label for="zip_code" class="form-label">Código Postal</label>
                    <input type="text" class="form-control" id="zip_code" name="zip_code">
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label">Estado</label>
                    <select class="form-select" id="status" name="status">
                        <option value="activa">Activa</option>
                        <option value="anulada">Anulada</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="is_active" class="form-label">¿Está activa?</label>
                    <select class="form-select" id="is_active" name="is_active">
                        <option value="1">Sí</option>
                        <option value="0">No</option>
                    </select>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-grow-1">Crear Tienda</button>
                    <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
