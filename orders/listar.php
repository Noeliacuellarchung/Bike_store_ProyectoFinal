<?php
require_once(__DIR__ . '/../config/db.php');
if (session_status() === PHP_SESSION_NONE) session_start();

// Paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 5; // Limitar a 5 resultados por página
$offset = ($page - 1) * $limit;

// Obtener el filtro de búsqueda
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Detectar dinámicamente la columna de cliente
try {
    $stmt = $pdo->query("DESCRIBE orders");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $clientCol = in_array('customer_id', $columns) ? 'customer_id' : null;
} catch (Exception $e) {
    $clientCol = null;
}

$params = [];
$countParams = [];

// Base de la consulta
$select = "SELECT 
            o.order_id, 
            o.order_date, 
            o.estado,
            c.first_name,
            c.last_name,
            GROUP_CONCAT(p.product_name SEPARATOR ', ') as product_names, 
            SUM(oi.quantity * oi.price * (1 - oi.discount / 100)) as total_discount";

$from = " FROM orders o 
           LEFT JOIN order_items oi ON o.order_id = oi.order_id 
           LEFT JOIN productos p ON oi.product_id = p.product_id
           LEFT JOIN customers c ON o.customer_id = c.customer_id";

// Contar el total de pedidos
$countSql = "SELECT COUNT(DISTINCT o.order_id) " . $from;

$whereClauses = [];
$baseParams = [];

if (!empty($search)) {
    $searchWhere = [];
    if ($clientCol) {
        $searchWhere[] = "c.first_name LIKE ?";
        $baseParams[] = '%' . $search . '%';
        $searchWhere[] = "c.last_name LIKE ?";
        $baseParams[] = '%' . $search . '%';
    }
    $searchWhere[] = "o.order_id LIKE ?";
    $baseParams[] = '%' . $search . '%';
    $searchWhere[] = "o.estado LIKE ?";
    $baseParams[] = '%' . $search . '%';
    $whereClauses[] = "(" . implode(' OR ', $searchWhere) . ")";
}

$countParams = $baseParams;
$params = $baseParams;

$whereSql = "";
if (!empty($whereClauses)) {
    $whereSql = " WHERE " . implode(' AND ', $whereClauses);
}

$sql = $select . $from . $whereSql;
$countSql .= $whereSql;

// Obtener el total de pedidos para la paginación
$totalStmt = $pdo->prepare($countSql);
$totalStmt->execute($countParams);
$totalPedidos = $totalStmt->fetchColumn();

// Si totalPedidos es falso (por algún error), establecer en 0
if ($totalPedidos === false) {
    $totalPedidos = 0;
}

// Calcular el total de páginas
$totalPages = ceil($totalPedidos / $limit);

// Si totalPages es 0 (por ejemplo, si no hay pedidos)
if ($totalPages == 0) {
    $totalPages = 1; // Para evitar que no se muestre la paginación
}

// Obtener los pedidos para la página actual
$sql .= " GROUP BY o.order_id, c.first_name, c.last_name ORDER BY o.order_id ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($sql);
// Bind de los parámetros dinámicos
for ($i = 0; $i < count($params); $i++) {
    if ($i === count($params) - 2 || $i === count($params) - 1) {
        $stmt->bindValue($i + 1, $params[$i], PDO::PARAM_INT);
    } else {
        $stmt->bindValue($i + 1, $params[$i], PDO::PARAM_STR);
    }
}
$stmt->execute();
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/header.php'); ?>

<div class="container mt-5">
    <h2 class="mb-4 text-center">Listado de Pedidos</h2>

    <!-- Mensajes de alerta -->
    <?php if (isset($_GET['mensaje'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($_GET['mensaje']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($_GET['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Filtro y botones -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <form method="POST" class="d-flex" style="max-width: 400px;">
            <input type="text" class="form-control" name="search" placeholder="Buscar por cliente, pedido, estado..." value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-primary ms-2" type="submit">Buscar</button>
        </form>
        <div class="d-flex gap-3">
            <a href="crear.php" class="btn btn-success">➕ Crear Pedido</a>
            <a href="/bike_storev1/" class="btn btn-secondary">Volver al Inicio</a>
        </div>
    </div>

    <!-- Tabla de Pedidos -->
    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover">
            <thead class="table-dark">
                <tr>
                    <th>ID Pedido</th>
                    <th>Cliente</th>
                    <th>Productos</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Total con Descuento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pedidos)): ?>
                    <?php foreach ($pedidos as $pedido): ?>
                        <tr>
                            <td><?= htmlspecialchars($pedido['order_id']) ?></td>
                            <td><?= htmlspecialchars(trim($pedido['first_name'] . ' ' . $pedido['last_name'])) ?: 'N/A' ?></td>
                            <td><?= htmlspecialchars($pedido['product_names'] ?? 'Sin productos') ?></td>
                            <td><?= htmlspecialchars($pedido['order_date']) ?></td>
                            <td><?= htmlspecialchars($pedido['estado']) ?></td>
                            <td><?= number_format($pedido['total_discount'] ?? 0, 2) ?> Bs</td>
                            <td>
                                <a href="editar.php?order_id=<?= $pedido['order_id'] ?>" class="btn btn-warning btn-sm">Editar</a>
                                <a href="anular.php?order_id=<?= $pedido['order_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Está seguro de anular este pedido?')">Anular</a>
                                <a href="ver_pedido.php?order_id=<?= $pedido['order_id'] ?>" class="btn btn-primary btn-sm">Ver</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No se encontraron pedidos que coincidan con la búsqueda.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <nav>
        <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=1&search=<?= urlencode($search) ?>">Primero</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Anterior</a>
                </li>
            <?php endif; ?>

            <?php
            $maxPagesToShow = 5;
            $startPage = max(1, $page - floor($maxPagesToShow / 2));
            $endPage = min($totalPages, $startPage + $maxPagesToShow - 1);

            if ($endPage - $startPage < $maxPagesToShow - 1) {
                $startPage = max(1, $endPage - $maxPagesToShow + 1);
            }

            for ($i = $startPage; $i <= $endPage; $i++): ?>
                <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Siguiente</a>
                </li>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $totalPages ?>&search=<?= urlencode($search) ?>">Último</a>
                </li>
            <?php endif; ?>
        </ul>
    </nav>
</div>

<?php include_once($_SERVER['DOCUMENT_ROOT'].'/bike_storev1/includes/footer.php'); ?>
