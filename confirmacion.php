<?php
require_once('config/db.php');
require_once('config/constants.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Obtener order_id de la URL
$order_id = $_GET['order_id'] ?? null;

if (!$order_id || !is_numeric($order_id)) {
    header('Location: tienda.php');
    exit();
}

// Obtener datos del pedido
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$order_id]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) {
        header('Location: tienda.php');
        exit();
    }

    // Obtener items del pedido (con imagen si existe). Hacemos adaptación por si las columnas varían.
    $items = [];
    try {
        // Intento estándar
        $stmt = $pdo->prepare(
            "SELECT oi.*, p.product_name as producto_nombre, p.image as producto_imagen \n" .
            "FROM order_items oi \n" .
            "LEFT JOIN productos p ON oi.producto_id = p.product_id \n" .
            "WHERE oi.order_id = ?"
        );
        $stmt->execute([$order_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Si no trae filas, intentar columnas alternativas
        if (count($items) === 0) {
            $stmt = $pdo->prepare(
                "SELECT oi.*, p.product_name as producto_nombre, p.image as producto_imagen \n" .
                "FROM order_items oi \n" .
                "LEFT JOIN productos p ON oi.product_id = p.product_id \n" .
                "WHERE oi.order_id = ?"
            );
            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        // Silenciar; $items quedará vacío
        $items = [];
    }

} catch (Exception $e) {
    die("ERROR en la consulta de confirmacion.php: " . $e->getMessage());
}

// Mapa de métodos de pago
$metodos_pago = [
    'transferencia' => ['nombre' => 'Transferencia Bancaria', 'icono' => 'bank'],
    'wallet_qr' => ['nombre' => 'Carteras Electrónicas (QR)', 'icono' => 'qr-code'],
    'debito' => ['nombre' => 'Débito Automático', 'icono' => 'credit-card'],
    'efectivo' => ['nombre' => 'Efectivo', 'icono' => 'cash-coin']
];

$metodo_info = $metodos_pago[$pedido['metodo_pago']] ?? ['nombre' => 'Desconocido', 'icono' => 'question-circle'];

// Estados map (para barra de progreso y badges)
$estados = [
    'pendiente' => ['badge' => 'warning', 'texto' => 'Pendiente', 'step' => 1],
    'procesando' => ['badge' => 'info', 'texto' => 'Procesando', 'step' => 2],
    'enviado' => ['badge' => 'primary', 'texto' => 'Enviado', 'step' => 3],
    'entregado' => ['badge' => 'success', 'texto' => 'Entregado', 'step' => 4],
    'cancelado' => ['badge' => 'danger', 'texto' => 'Cancelado', 'step' => 0]
];

// Normalizar estado crudo y mapear sinónimos rápidos
$estado_raw = $pedido['estado'] ?? null;
$estado_key = $estado_raw !== null ? strtolower(trim($estado_raw)) : '';
$syn = ['anulado' => 'cancelado', 'anulada' => 'cancelado'];
$estado_mapped = $syn[$estado_key] ?? $estado_key;
$estado_info = $estados[$estado_mapped] ?? ['badge' => 'secondary', 'texto' => ($estado_raw ?: 'Desconocido'), 'step' => 0];

// Calcular total si no viene
$display_total = $pedido['total'] ?? null;
if (!is_numeric($display_total) || floatval($display_total) == 0) {
    try {
        $tstmt = $pdo->prepare("SELECT SUM((precio * cantidad)) as calc_total FROM order_items WHERE order_id = ?");
        $tstmt->execute([$order_id]);
        $calc = $tstmt->fetch(PDO::FETCH_ASSOC);
        $display_total = $calc['calc_total'] ?? 0;
    } catch (Exception $e) {
        $display_total = 0;
    }
}
$display_total = is_numeric($display_total) ? floatval($display_total) : 0;

include_once('includes/header.php');
?>

<div class="container-fluid py-5 bg-light" style="min-height: 100vh;">
    <div class="container">
        <!-- Encabezado de éxito -->
        <div class="text-center mb-5">
            <div style="font-size: 4rem; color: #28a745; margin-bottom: 1rem;">
                <i class="bi bi-check-circle"></i>
            </div>
            <h1 class="display-5 fw-bold text-success mb-3">¡Pedido Confirmado!</h1>
            <p class="lead text-muted">Tu compra ha sido procesada exitosamente</p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- Información principal del pedido -->
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-body p-5">
                        <div class="row g-4">
                            <!-- Número de pedido -->
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">NÚMERO DE PEDIDO</h6>
                                <div class="d-flex align-items-center gap-2">
                                    <h3 class="fw-bold text-primary mb-0"><?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h3>
                                    <button id="btnCopyId" class="btn btn-sm btn-outline-secondary" title="Copiar ID"><i class="bi bi-clipboard"></i></button>
                                    <button id="btnPrint" class="btn btn-sm btn-outline-secondary" title="Imprimir"><i class="bi bi-printer"></i></button>
                                </div>
                                <div class="text-muted small mt-1">ID interno: <code id="orderIdRaw"><?php echo htmlspecialchars($order_id); ?></code></div>
                            </div>

                            <!-- Fecha -->
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">FECHA</h6>
                                <h3 class="fw-bold"><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_creacion'])); ?></h3>
                            </div>

                            <!-- Cliente -->
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">CLIENTE</h6>
                                <p class="mb-0"><strong><?php echo htmlspecialchars($pedido['cliente_nombre'] ?? ''); ?></strong></p>
                                <p class="mb-0 small text-muted"><?php echo htmlspecialchars($pedido['cliente_email'] ?? ''); ?></p>
                                <p class="mb-0 small text-muted"><?php echo htmlspecialchars($pedido['cliente_telefono'] ?? ''); ?></p>
                            </div>

                            <!-- Dirección -->
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">DIRECCIÓN DE ENVÍO</h6>
                                <p class="mb-0"><strong><?php echo htmlspecialchars($pedido['cliente_direccion'] ?? ''); ?></strong></p>
                            </div>

                            <!-- Método de pago -->
                            <div class="col-md-6">
                                <h6 class="text-muted mb-2">MÉTODO DE PAGO</h6>
                                <p class="mb-0">
                                    <i class="bi bi-<?php echo $metodo_info['icono']; ?> me-2"></i>
                                    <strong><?php echo $metodo_info['nombre']; ?></strong>
                                </p>
                            </div>

                            <!-- Estado y progreso -->
                            <div class="col-12 mt-3">
                                <h6 class="text-muted mb-2">ESTADO</h6>
                                <div class="d-flex align-items-center mb-2">
                                    <span class="badge bg-<?php echo $estado_info['badge']; ?> me-2"><i class="bi bi-info-circle me-1"></i><?php echo htmlspecialchars($estado_info['texto']); ?></span>
                                    <?php if (($estado_raw ?? '') !== '' && !in_array($estado_mapped, array_keys($estados))): ?>
                                        <small class="text-muted">(<?php echo htmlspecialchars($estado_raw); ?>)</small>
                                    <?php endif; ?>
                                </div>

                                <div class="progress" style="height:10px; border-radius:10px; overflow:hidden;">
                                    <?php
                                        // Simple progress: step 1-4 map to 25% increments
                                        $progress = isset($estado_info['step']) && $estado_info['step'] > 0 ? ($estado_info['step'] / 4.0) * 100 : 0;
                                    ?>
                                    <div class="progress-bar bg-<?php echo $estado_info['badge']; ?>" role="progressbar" style="width: <?php echo $progress; ?>%;" aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Detalle de productos -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Productos Pedidos</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php foreach ($items as $item):
                                $prodName = $item['producto_nombre'] ?? ($item['nombre'] ?? 'Producto eliminado');
                                $qty = $item['cantidad'] ?? ($item['quantity'] ?? 1);
                                $price = $item['precio'] ?? ($item['price'] ?? 0);
                                $img = $item['producto_imagen'] ?? ($item['imagen'] ?? '');
                                if ($img && !preg_match('#^https?://#', $img)) {
                                    $img = rtrim(BASE_URL, '/') . '/' . ltrim($img, '/');
                                }
                            ?>
                                <div class="list-group-item d-flex align-items-center">
                                    <div style="width:64px; height:64px; flex: 0 0 64px;">
                                        <?php if ($img): ?>
                                            <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($prodName); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid #eee;">
                                        <?php else: ?>
                                            <div style="width:64px;height:64px;border-radius:8px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;border:1px solid #eee;">
                                                <i class="bi bi-box-seam"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <div class="fw-bold"><?php echo htmlspecialchars($prodName); ?></div>
                                                <div class="small text-muted">Cantidad: <?php echo intval($qty); ?></div>
                                            </div>
                                            <div class="text-end">
                                                <div class="fw-bold">Bs. <?php echo number_format($price * $qty, 2); ?></div>
                                                <div class="small text-muted">Bs. <?php echo number_format($price, 2); ?> / unidad</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Totales -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 offset-md-6">
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Subtotal:</span>
                                    <strong>Bs. <?php echo number_format($display_total, 2); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Envío:</span>
                                    <strong class="text-success">Gratis</strong>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between">
                                    <h5>TOTAL:</h5>
                                    <h4 class="text-primary fw-bold">Bs. <?php echo number_format($display_total, 2); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Próximos pasos -->
                <div class="alert alert-info mb-4">
                    <h6 class="alert-heading"><i class="bi bi-info-circle me-2"></i>Próximos Pasos</h6>
                    <p class="mb-2">
                        <strong>1. Confirmación:</strong> Recibirás un email con los detalles de tu pedido
                    </p>
                    <p class="mb-2">
                        <strong>2. Preparación:</strong> Tu pedido será preparado para el envío
                    </p>
                    <p class="mb-2">
                        <strong>3. Entrega:</strong> Recibirás tu compra en la dirección indicada
                    </p>
                    <p class="mb-0">
                        <strong>4. Seguimiento:</strong> Podrás ver el estado de tu pedido en tu cuenta
                    </p>
                </div>

                <!-- Botones de acción -->
                <div class="d-flex gap-2 flex-wrap">
                    <button id="btnDescargarPDF" class="btn btn-outline-success flex-grow-1" title="Descargar factura en PDF">
                        <i class="bi bi-file-pdf me-2"></i>Descargar PDF
                    </button>
                    <button id="btnCopyLink" class="btn btn-outline-secondary flex-grow-1" title="Copiar enlace de este pedido"><i class="bi bi-link-45deg me-2"></i>Copiar enlace</button>
                    <?php
                    // Mostrar enlace al PDF guardado si existe
                    $pdfPath = __DIR__ . '/uploads/invoices/factura_' . str_pad($order_id, 6, '0', STR_PAD_LEFT) . '.pdf';
                    if (file_exists($pdfPath)) {
                        echo '<a class="btn btn-outline-success flex-grow-1" href="uploads/invoices/factura_' . str_pad($order_id,6,'0',STR_PAD_LEFT) . '.pdf" target="_blank"><i class="bi bi-download me-2"></i>Archivo Factura</a>';
                    }
                    ?>
                    <a href="tienda.php" class="btn btn-outline-primary flex-grow-1">
                        <i class="bi bi-shop me-2"></i>Seguir Comprando
                    </a>
                    <a href="ver_factura.php?order_id=<?php echo $order_id; ?>" class="btn btn-primary flex-grow-1">
                        <i class="bi bi-file-text me-2"></i>Ver Factura
                    </a>
                </div>
            </div>

            <!-- Panel lateral -->
            <div class="col-lg-4">
                <div class="card shadow-sm bg-light sticky-top" style="top: 100px;">
                    <div class="card-body text-center">
                        <div style="font-size: 3rem; color: #28a745; margin-bottom: 1rem;">
                            <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <h5 class="fw-bold mb-2">Compra Completada</h5>
                        <p class="text-muted mb-3">
                            Tu pedido ha sido registrado en nuestro sistema y será procesado pronto.
                        </p>
                        
                        <div class="d-grid gap-2">
                            <?php if (isset($_SESSION['user_id']) || isset($_SESSION['usuario_id'])): ?>
                                <a href="pedidos.php" class="btn btn-success">
                                    <i class="bi bi-box-seam me-2"></i>Ver Mis Pedidos
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-success">
                                    <i class="bi bi-box-seam me-2"></i>Registra una Cuenta
                                </a>
                            <?php endif; ?>
                        </div>

                        <hr>

                        <div class="text-start">
                            <h6 class="text-muted mb-3">Información de Contacto</h6>
                            <p class="small mb-2">
                                <i class="bi bi-telephone me-2"></i>
                                <strong><?php echo TIENDA_TELEFONO; ?></strong>
                            </p>
                            <p class="small mb-2">
                                <i class="bi bi-envelope me-2"></i>
                                <strong><?php echo TIENDA_EMAIL; ?></strong>
                            </p>
                            <p class="small">
                                <i class="bi bi-clock me-2"></i>
                                <strong><?php echo TIENDA_HORARIO; ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Limpiar localStorage del carrito cuando se llega a confirmación
    try { localStorage.removeItem('carrito'); } catch(e){}

    const orderId = '<?php echo htmlspecialchars($order_id); ?>';

    // Copy ID
    const btnCopy = document.getElementById('btnCopyId');
    if (btnCopy) {
        btnCopy.addEventListener('click', function() {
            navigator.clipboard?.writeText(orderId).then(() => {
                btnCopy.innerHTML = '<i class="bi bi-clipboard-check"></i>';
                setTimeout(() => btnCopy.innerHTML = '<i class="bi bi-clipboard"></i>', 2000);
           
