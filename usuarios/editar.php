<?php
require_once(__DIR__ . '/../config/db.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $usuario = $_POST['usuario'];
    $password = $_POST['password'] ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
    $email = $_POST['email'];
    $role = $_POST['role'];

    // Actualizar usuario en la base de datos
    $sql = "UPDATE usuarios SET usuario = ?, password = ?, email = ?, role = ? WHERE user_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario, $password, $email, $role, $user_id]);

    // Redirigir al listado de usuarios después de la actualización
    header("Location: listar.php");
    exit();
}

$user_id = $_GET['user_id'];
$sql = "SELECT * FROM usuarios WHERE user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$usuario = $stmt->fetch();

?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Editar Usuario</h2>

        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <!-- Formulario con estilo Bootstrap -->
                <form method="post" class="shadow-sm p-4 rounded border bg-white">
            <input type="hidden" name="user_id" value="<?= $usuario['user_id'] ?>">

            <div class="mb-3">
                <label for="usuario" class="form-label">Usuario</label>
                <input type="text" class="form-control" id="usuario" name="usuario" value="<?= $usuario['usuario'] ?>" required>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Deja vacío si no deseas cambiarla">
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= $usuario['email'] ?>" required>
            </div>

            <div class="mb-3">
                <label for="role" class="form-label">Rol</label>
                <select class="form-select" id="role" name="role" required>
                    <option value="admin" <?= $usuario['role'] == 'admin' ? 'selected' : '' ?>>Administrador</option>
                    <option value="user" <?= $usuario['role'] == 'user' ? 'selected' : '' ?>>Usuario</option>
                </select>
            </div>

                    <!-- Botones de acción -->
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Actualizar Usuario</button>
                        <a href="listar.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
