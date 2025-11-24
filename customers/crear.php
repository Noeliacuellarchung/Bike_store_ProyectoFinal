<?php
require_once(__DIR__ . '/../config/db.php');

$imagen_path = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $street = $_POST['street'];
    $city = $_POST['city'];
    $state = $_POST['state'];

    if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] == 0) {
        $target_dir = $_SERVER['DOCUMENT_ROOT'] . '/bike_storev1/uploads/customers/';
        $target_file = $target_dir . basename($_FILES["imagen"]["name"]);
        $imageFileType = strtolower(pathinfo($target_file,PATHINFO_EXTENSION));

        // Check if image file is a actual image or fake image
        $check = getimagesize($_FILES["imagen"]["tmp_name"]);
        if($check !== false) {
            // Allow certain file formats
            if($imageFileType == "jpg" || $imageFileType == "png" || $imageFileType == "jpeg"
            || $imageFileType == "gif" ) {
                if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $target_file)) {
                    $imagen_path = '/bike_storev1/uploads/customers/' . basename($_FILES["imagen"]["name"]);
                }
            }
        }
    }

    // Insertar nuevo cliente en la base de datos
    $sql = "INSERT INTO customers (first_name, last_name, email, phone, street, city, state, imagen) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$first_name, $last_name, $email, $phone, $street, $city, $state, $imagen_path]);

    // Redirigir automáticamente al listado de clientes después de crear el nuevo cliente
    header("Location: listar.php");
    exit();
}
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Crear Cliente</h2>

        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <!-- Formulario con estilo Bootstrap -->
                <form method="post" class="shadow-sm p-4 rounded border bg-white" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Apellido</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Teléfono</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>

                    <div class="mb-3">
                        <label for="street" class="form-label">Calle</label>
                        <input type="text" class="form-control" id="street" name="street">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">Ciudad</label>
                            <input type="text" class="form-control" id="city" name="city">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="state" class="form-label">Estado/Provincia</label>
                            <input type="text" class="form-control" id="state" name="state">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="imagen" class="form-label">Imagen</label>
                        <input type="file" class="form-control" id="imagen" name="imagen">
                    </div>

                    <!-- Botones: Crear y Cancelar -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-grow-1">Crear Cliente</button>
                        <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div><?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
