<?php
require_once('config/db.php');
require_once('config/constants.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar que esté logueado
if (!isset($_SESSION['user_id']) && !isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'] ?? $_SESSION['usuario_id'];

// Obtener pedidos del usuario
try {
    $userColumn = 'customer_id';

    $stmt = $pdo->prepare("
        SELECT * FROM orders 
        WHERE {$userColumn} = ? 
        ORDER BY CAST(order_id AS UNSIGNED) DESC
    ");
    $stmt->execute([$user_id]);
    $pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    $pedidos = [];
}

// Debugging
// echo "User ID: " . $user_id;
// echo "Number of orders: " . count($pedidos);
// print_r($pedidos);

// Mapa de métodos de pago
$metodos_pago = [
    'transferencia' => 'Transferencia Bancaria',
    'wallet_qr' => 'Carteras Electrónicas (QR)',
    'debito' => 'Débito Automático',
    'efectivo' => 'Efectivo'
];

// Mapa de estados
$estados = [
    'pendiente' => ['badge' => 'warning', 'icono' => 'hourglass-split', 'texto' => 'Pendiente'],
    'procesando' => ['badge' => 'info', 'icono' => 'arrow-repeat', 'texto' => 'Procesando'],
    'enviado' => ['badge' => 'primary', 'icono' => 'truck', 'texto' => 'Enviado'],
    'entregado' => ['badge' => 'success', 'icono' => 'check-circle', 'texto' => 'Entregado'],
    'cancelado' => ['badge' => 'danger', 'icono' => 'x-circle', 'texto' => 'Cancelado']
];

?>

<?php include_once('includes/header.php'); ?>

<div class="container-fluid py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-5">Mis Pedidos</h1>

        <?php if (count($pedidos) > 0): ?>
            <div class="row g-4">
                <?php foreach ($pedidos as $pedido): ?>
                    <?php
                        // Evitar warnings por claves indefinidas
                        $pedido_estado = $pedido['estado'] ?? null; // valor crudo
                        $pedido_metodo = $pedido['metodo_pago'] ?? null;
                        $pedido_id = $pedido['order_id'] ?? null;
                        $pedido_fecha = $pedido['fecha_creacion'] ?? null;
                        $pedido_direccion = $pedido['cliente_direccion'] ?? '';

                        // Normalizar y mapear estados que provengan de esquemas o valores antiguos
                        $estado_raw = is_null($pedido_estado) ? null : (string)$pedido_estado;
                        $estado_key = $estado_raw !== null ? strtolower(trim($estado_raw)) : '';
                        // Sinónimos comunes -> mapa a claves internas
                        $synonyms = [
                            'anulado' => 'cancelado',
                            'anulada' => 'cancelado',
                            'cancelado' => 'cancelado',
                            'pendiente' => 'pendiente',
                            'procesando' => 'procesando',
                            'enviado' => 'enviado',
                            'entregado' => 'entregado'
                        ];
                        $estado_mapped = $synonyms[$estado_key] ?? null;
                        $estado_info = $estados[$estado_mapped] ?? ['badge' => 'secondary', 'icono' => 'question-circle', 'texto' => 'Desconocido'];
                        $metodo_text = $metodos_pago[$pedido_metodo] ?? 'Desconocido';

                        // Mostrar y calcular información de items: número de artículos y lista corta de productos
                        $items_count = 0;
                        $items_preview = [];
                        $display_total = $pedido['total'] ?? null;

                        try {
                            $oiOrderCol = 'order_id';
                            $oiProductCol = 'producto_id';
                            $oiQtyCol = 'cantidad';
                            $oiPriceCol = 'precio';

                            // Contar items (sum cantidad si existe, si no usar COUNT)
                            if ($oiQtyCol) {
                                $countSql = "SELECT SUM({$oiQtyCol}) as items_count FROM order_items WHERE {$oiOrderCol} = ?";
                                $cstmt = $pdo->prepare($countSql);
                                $cstmt->execute([$pedido_id]);
                                $cres = $cstmt->fetch(PDO::FETCH_ASSOC);
                                $items_count = intval($cres['items_count'] ?? 0);
                            } else {
                                $cstmt = $pdo->prepare("SELECT COUNT(*) as items_count FROM order_items WHERE {$oiOrderCol} = ?");
                                $cstmt->execute([$pedido_id]);
                                $cres = $cstmt->fetch(PDO::FETCH_ASSOC);
                                $items_count = intval($cres['items_count'] ?? 0);
                            }

                            // Obtener hasta 3 productos para preview (intentar unir con `productos` por varias columnas comunes)
                            $joinCondition = '';
                            if ($oiProductCol) {
                                $joinCondition = "p.id = oi.{$oiProductCol}";
                            } else {
                                // Si no hay columna de producto, sólo tomamos filas de order_items
                                $joinCondition = '0=1';
                            }

                            $previewSql = "SELECT oi.*, p.nombre AS producto_nombre, p.imagen AS producto_imagen
                                           FROM order_items oi
                                           LEFT JOIN productos p ON {$joinCondition}
                                           WHERE oi.{$oiOrderCol} = ?
                                           LIMIT 3";
                            $pstmt = $pdo->prepare($previewSql);
                            $pstmt->execute([$pedido_id]);
                            $items_preview = $pstmt->fetchAll(PDO::FETCH_ASSOC);

                            // Si total no existe o es 0, calcular desde order_items
                            if (!is_numeric($display_total) || floatval($display_total) == 0) {
                                if ($oiPriceCol && $oiQtyCol) {
                                    $tsql = "SELECT SUM({$oiPriceCol} * {$oiQtyCol}) as calc_total FROM order_items WHERE {$oiOrderCol} = ?";
                                } elseif ($oiPriceCol) {
                                    $tsql = "SELECT SUM({$oiPriceCol}) as calc_total FROM order_items WHERE {$oiOrderCol} = ?";
                                } else {
                                    $tsql = null;
                                }

                                if ($tsql) {
                                    $tstmt = $pdo->prepare($tsql);
                                    $tstmt->execute([$pedido_id]);
                                    $calc = $tstmt->fetch(PDO::FETCH_ASSOC);
                                    $display_total = $calc['calc_total'] ?? 0;
                                } else {
                                    $display_total = 0;
                                }
                            }

                        } catch (Exception $e) {
                            // En caso de error, asegurar valores por defecto
                            $items_count = $items_count ?? 0;
                            $items_preview = $items_preview ?? [];
                            $display_total = $display_total ?? 0;
                        }

                        // Normalizar display_total a número
                        $display_total = is_numeric($display_total) ? floatval($display_total) : 0;
                    ?>
                    <div class="col-lg-6 col-xl-4">
                        <div class="card shadow-sm h-100 hover-shadow" style="transition: all 0.3s ease;">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 class="text-muted mb-1">Pedido #<?= str_pad($pedido_id ?? 0, 6, '0', STR_PAD_LEFT) ?></h6>
                                        <small class="text-muted"><?= $pedido_fecha ? date('d/m/Y H:i', strtotime($pedido_fecha)) : '' ?></small>
                                    </div>
                                    <span class="badge bg-<?= $estado_info['badge'] ?>">
                                        <i class="bi bi-<?= $estado_info['icono'] ?> me-1"></i>
                                        <?= $estado_info['texto'] ?><?php if ($estado_info['texto'] === 'Desconocido' && !is_null($estado_raw) && $estado_raw !== ''): ?>
                                            &nbsp;<small class="text-white-50">(<?= htmlspecialchars($estado_raw) ?>)</small>
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <p class="mb-2">
                                        <small class="text-muted">Método de pago:</small><br>
                                        <strong><?= $metodo_text ?></strong>
                                    </p>
                                    <p class="mb-0">
                                        <small class="text-muted">Dirección:</small><br>
                                        <strong><?= htmlspecialchars($pedido_direccion) ?></strong>
                                    </p>
                                </div>

                                <hr>

                                <div class="mb-3">
                                    <small class="text-muted">Artículos:</small>
                                    <div class="d-flex align-items-center mt-2">
                                        <div class="me-2 badge bg-light text-dark border">
                                            <strong><?= intval($items_count) ?></strong>
                                            <div style="font-size:0.75rem;">items</div>
                                        </div>
                                        <div class="d-flex">
                                            <?php foreach ($items_preview as $it):
                                                $prodName = $it['producto_nombre'] ?? $it['nombre'] ?? 'Artículo';
                                                $img = $it['producto_imagen'] ?? $it['imagen'] ?? '';
                                                if ($img && !preg_match('#^https?://#', $img)) {
                                                    $img = rtrim(BASE_URL, '/') . '/' . ltrim($img, '/');
                                                }
                                            ?>
                                                <div class="me-2 text-center" style="width:56px;">
                                                    <?php if ($img): ?>
                                                        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($prodName) ?>" style="width:48px;height:48px;object-fit:cover;border-radius:6px;border:1px solid #eee;">
                                                    <?php else: ?>
                                                        <div style="width:48px;height:48px;border-radius:6px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;border:1px solid #eee;">
                                                            <i class="bi bi-box-seam"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div style="font-size:0.7rem;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:56px;"><?= htmlspecialchars($prodName) ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">Total:</span>
                                    <h5 class="mb-0 text-primary fw-bold">Bs. <?= number_format($display_total, 2) ?></h5>
                                </div>
                            </div>
                            <div class="card-footer bg-light d-flex gap-2">
                                <a href="confirmacion.php?order_id=<?= htmlspecialchars($pedido_id) ?>" class="btn btn-sm btn-outline-primary w-100">
                                    <i class="bi bi-eye me-1"></i>Ver Detalles
                                </a>
                                <a href="ver_factura.php?order_id=<?= htmlspecialchars($pedido_id) ?>" class="btn btn-sm btn-outline-success w-100">
                                    <i class="bi bi-file-text me-1"></i>Ver Factura
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <div class="text-center py-5">
                    <div style="font-size: 3rem; color: #0d6efd; margin-bottom: 1rem;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <h5 class="mb-2">No tienes pedidos aún</h5>
                    <p class="text-muted mb-3">Comienza a comprar en nuestra tienda</p>
                    <a href="tienda.php" class="btn btn-primary">
                        <i class="bi bi-shop me-2"></i>Ir a la Tienda
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>

<style>
.hover-shadow {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.hover-shadow:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}
</style>
