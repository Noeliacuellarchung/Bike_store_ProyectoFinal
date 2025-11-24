<?php
require_once('config/db.php');
require_once('config/constants.php');
require_once __DIR__ . '/vendor/autoload.php';  // Asegúrate de incluir el autoloader de DomPDF

use Dompdf\Dompdf;
use Dompdf\Options;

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

    // Obtener información del cliente desde la tabla 'customers'
    $stmt_cliente = $pdo->prepare("SELECT first_name, last_name, email, phone FROM customers WHERE customer_id = ?");
    $stmt_cliente->execute([$pedido['customer_id']]);
    $cliente = $stmt_cliente->fetch(PDO::FETCH_ASSOC);

    // Si no encontramos al cliente, asignamos valores por defecto
    if (!$cliente) {
        $cliente = ['first_name' => 'N/A', 'last_name' => 'N/A', 'email' => 'N/A', 'phone' => 'N/A'];
    }

    // Obtener los items del pedido
    $stmt_items = $pdo->prepare("
        SELECT oi.*, p.product_name 
        FROM order_items oi
        LEFT JOIN productos p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt_items->execute([$order_id]);
    $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

    // Calcular el total si no viene
    $itemsTotal = 0;
    foreach ($items as $it) {
        $precio = isset($it['price']) ? floatval($it['price']) : 0;
        $cantidad = isset($it['quantity']) ? intval($it['quantity']) : 0;
        $itemsTotal += $precio * $cantidad;
    }

    if (!isset($pedido['total']) || $pedido['total'] === null || $pedido['total'] === '' || !is_numeric($pedido['total']) || floatval($pedido['total']) == 0) {
        $pedido['total'] = $itemsTotal;
    }

    // Generar código de rastreo único si no existe
    $tracking_code = 'TRACK-' . strtoupper(substr(md5($order_id . $pedido['order_date']), 0, 12));

} catch (Exception $e) {
    header('Location: tienda.php');
    exit();
}

// Si el usuario quiere generar el PDF, se maneja aquí
if (isset($_GET['pdf']) && $_GET['pdf'] == '1') {
    // Crear el contenido HTML para el PDF
    $html = '
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .header { text-align: center; }
            .footer { text-align: center; margin-top: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            table, th, td { border: 1px solid #000; }
            th, td { padding: 8px; text-align: left; }
            .total { text-align: right; font-weight: bold; }
        </style>
    </head>
    <body>

        <div class="header">
            <h2>Factura de Pedido</h2>
            <p><strong>Pedido #'.$order_id.'</strong></p>
            <p><strong>Fecha:</strong> '.$pedido['order_date'].'</p>
        </div>

        <div>
            <h3>Cliente:</h3>
            <p>'.(isset($cliente['first_name']) ? htmlspecialchars($cliente['first_name']) : 'N/A').' '.(isset($cliente['last_name']) ? htmlspecialchars($cliente['last_name']) : 'N/A').'</p>
            <p>Email: '.(isset($cliente['email']) ? htmlspecialchars($cliente['email']) : 'N/A').'</p>
            <p>Teléfono: '.(isset($cliente['phone']) ? htmlspecialchars($cliente['phone']) : 'N/A').'</p>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Precio Unitario</th>
                    <th>Descuento (%)</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>';

    $total = 0;
    foreach ($items as $item) {
        $subtotal = $item['quantity'] * $item['price'] * (1 - $item['discount'] / 100);
        $total += $subtotal;
        $html .= '
        <tr>
            <td>' . (isset($item['product_name']) ? htmlspecialchars($item['product_name']) : 'Producto') . '</td>
            <td>' . (isset($item['quantity']) ? $item['quantity'] : 0) . '</td>
            <td>' . number_format($item['price'], 2) . ' Bs</td>
            <td>' . (isset($item['discount']) ? number_format($item['discount'], 2) : '0.00') . '%</td>
            <td>' . number_format($subtotal, 2) . ' Bs</td>
        </tr>';
    }

    $html .= '
    </tbody>
    </table>

    <div class="total">
        <p>Total: Bs. ' . number_format($total, 2) . '</p>
    </div>

    <div class="footer">
        <p>Gracias por su compra!</p>
    </div>

    </body>
    </html>';

    // Inicializar DomPDF
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->render();

    // Salida del PDF generado
    $dompdf->stream("factura_".$order_id.".pdf", array("Attachment" => 0)); // 0 para mostrar en el navegador, 1 para forzar descarga
    exit();
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Factura - Pedido #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none; }
            .factura-container { box-shadow: none; margin: 0; }
        }

        .factura-container {
            max-width: 900px;
            margin: 20px auto;
            background: white;
            padding: 40px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .factura-header {
            border-bottom: 3px solid #0d6efd;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .factura-numero {
            font-size: 2rem;
            font-weight: bold;
            color: #0d6efd;
        }

        .sello-pagado {
            position: absolute;
            top: 50px;
            right: 50px;
            font-size: 4rem;
            color: rgba(40, 167, 69, 0.1);
            transform: rotate(-20deg);
            z-index: 0;
        }

        table {
            margin: 20px 0;
        }

        .total-section {
            text-align: right;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #dee2e6;
        }

        .total-final {
            font-size: 1.5rem;
            font-weight: bold;
            color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="factura-container">
        <div class="sello-pagado">
            <i class="bi bi-check-circle-fill"></i>
        </div>

        <!-- Encabezado -->
        <div class="factura-header">
            <div class="row">
                <div class="col-md-6">
                    <h1 style="margin: 0; color: #0d6efd;">
                        <strong><?= TIENDA_NOMBRE ?></strong>
                    </h1>
                    <p class="text-muted mb-0">
                        <?= TIENDA_DIRECCION ?>
                    </p>
                    <p class="text-muted mb-0">
                        <?= TIENDA_TELEFONO ?> | <?= TIENDA_EMAIL ?>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <div class="factura-numero">FACTURA</div>
                    <h3 class="factura-numero">#<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></h3>
                </div>
            </div>
        </div>

        <!-- Información Cliente -->
        <div class="row mb-4">
            <div class="col-md-6">
                <h6 class="text-muted">CLIENTE</h6>
                <p class="mb-0"><strong><?= isset($cliente['first_name']) ? htmlspecialchars($cliente['first_name']) : 'N/A' ?> <?= isset($cliente['last_name']) ? htmlspecialchars($cliente['last_name']) : 'N/A' ?></strong></p>
                <p class="mb-0"><?= isset($cliente['email']) ? htmlspecialchars($cliente['email']) : 'N/A' ?></p>
                <p class="mb-0"><?= isset($cliente['phone']) ? htmlspecialchars($cliente['phone']) : 'N/A' ?></p>
            </div>
            <div class="col-md-6 text-end">
                <p class="mb-2">
                    <strong>Fecha de Emisión:</strong><br>
                    <?= isset($pedido['order_date']) ? date('d/m/Y', strtotime($pedido['order_date'])) : 'Fecha no disponible' ?>
                </p>
                <p class="mb-0">
                    <strong>Fecha de Vencimiento:</strong><br>
                    <?= isset($pedido['order_date']) ? date('d/m/Y', strtotime($pedido['order_date'] . ' +30 days')) : 'Fecha no disponible' ?>
                </p>
            </div>
        </div>

        <!-- Tabla de productos -->
        <table class="table table-striped">
            <thead class="table-light">
                <tr>
                    <th>Descripción del Producto</th>
                    <th class="text-center">Cantidad</th>
                    <th class="text-end">Valor Unitario</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td class="text-center"><?= $item['quantity'] ?></td>
                        <td class="text-end">Bs. <?= number_format($item['price'], 2) ?></td>
                        <td class="text-end">Bs. <?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totales -->
        <div class="total-section">
            <div class="row mb-3">
                <div class="col-6 text-end">
                    <strong>Total:</strong>
                </div>
                <div class="col-6 text-end">
                    Bs. <?= number_format($pedido['total'], 2) ?>
                </div>
            </div>
        </div>

        <!-- Footer de factura -->
        <div class="text-center mt-5 pt-5 border-top text-muted small">
            <p class="mb-1">Factura generada automáticamente por <?= TIENDA_NOMBRE ?></p>
            <p class="mb-1">Código de Rastreo: <strong><?= $tracking_code ?></strong></p>
            <p><?= date('d/m/Y H:i:s') ?></p>
            <p class="mt-3 small" style="font-size: 0.75rem;">
                <i class="bi bi-shield-check"></i> Compra protegida | 
                <i class="bi bi-truck"></i> Envío seguro | 
                <i class="bi bi-arrow-counterclockwise"></i> 30 días de garantía
            </p>
        </div>

        <!-- Botones de acción (no print) -->
        <div class="no-print">
            <div class="d-flex justify-content-center gap-2 py-4">
                <a href="ver_factura.php?order_id=<?= $order_id ?>&pdf=1" class="btn btn-success">
                    <i class="bi bi-file-pdf me-2"></i>Descargar PDF
                </a>
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="bi bi-printer me-2"></i>Imprimir Factura
                </button>
                <a href="confirmacion.php?order_id=<?= $order_id ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Volver
                </a>
                <a href="tienda.php" class="btn btn-outline-primary">
                    <i class="bi bi-shop me-2"></i>Seguir Comprando
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
