<?php
require_once(__DIR__ . '/../config/db.php');

// Verificar si se ha enviado un término de búsqueda
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Consulta SQL con filtro por usuario o ID
$sql = "SELECT * FROM usuarios WHERE usuario LIKE ? OR CAST(user_id AS CHAR) LIKE ?";
$stmt = $pdo->prepare($sql); 
$stmt->execute(['%' . $search . '%', '%' . $search . '%']);
$usuarios = $stmt->fetchAll();
?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

    <div class="container mt-5">
        <h2 class="mb-4 text-center text-primary">Lista de Usuarios</h2>
        
        <!-- Formulario de búsqueda y botones alineados -->
        <form method="post" class="mb-4 d-flex justify-content-between align-items-center flex-wrap">
            <!-- Campo de búsqueda con margen entre el input y el botón -->
            <div class="input-group mb-2" style="max-width: 350px;">
                <input type="text" class="form-control" name="search" placeholder="Buscar por usuario o ID" value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-primary ms-2" type="submit">Buscar</button> <!-- Espacio añadido con ms-2 -->
            </div>

            <!-- Botones alineados al costado del formulario, con márgenes ajustados -->
            <div class="d-flex mb-2">
                <a href="crear.php" class="btn btn-primary me-2">Agregar Usuario</a>
                <a href="../index.php" class="btn btn-secondary">Volver al Inicio</a>
            </div>
        </form>

        <!-- Tabla de usuarios -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover shadow-sm rounded">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?= $usuario['user_id'] ?></td>
                            <td><?= $usuario['usuario'] ?></td>
                            <td><?= $usuario['email'] ?></td>
                            <td><?= $usuario['role'] ?></td>
                            <td>
                                <a href="editar.php?user_id=<?= $usuario['user_id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="eliminar.php?user_id=<?= $usuario['user_id'] ?>" class="btn btn-danger btn-sm">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
