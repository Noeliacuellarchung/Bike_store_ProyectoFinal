<?php
require_once(__DIR__ . '/../config/db.php');
require_once('../config/constants.php');

if (session_status() === PHP_SESSION_NONE) session_start();

$order_id = $_GET['order_id'] ?? null;
if (!$order_id || !is_numeric($order_id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Order ID inválido']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pedido) {
        // intentar por order_id campo alternativo
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (!$pedido) {
        http_response_code(404);
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT oi.*, p.nombre as producto_nombre FROM order_items oi LEFT JOIN productos p ON oi.producto_id = p.id WHERE oi.order_id = ?");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Verificar que dompdf esté disponible
    $vendor = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($vendor)) {
        http_response_code(500);
        echo json_encode(['error' => 'Dependencias no instaladas. Ejecuta composer install en el proyecto.']);
        exit();
    }

    require_once $vendor;
    if (!class_exists('Dompdf\\Dompdf')) {
        http_response_code(500);
        echo json_encode(['error' => 'dompdf no encontrado en vendor.']);
        exit();
    }

    // Generar HTML simple para la factura (similar a generar_pdf.php)
    $tracking_code = 'TRACK-' . strtoupper(substr(md5($order_id . ($pedido['fecha_creacion'] ?? '')), 0, 12));

    $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{font-family:Arial,Helvetica,sans-serif}table{width:100%;border-collapse:collapse}th,td{padding:8px;border-bottom:1px solid #eee} .header{border-bottom:3px solid #0d6efd;padding-bottom:10px;margin-bottom:20px}</style></head><body>';
    $html .= '<div class="header"><h1>' . TIENDA_NOMBRE . ' - FACTURA</h1><div>Pedido #' . str_pad($order_id,6,'0',STR_PAD_LEFT) . ' - ' . date('d/m/Y', strtotime($pedido['fecha_creacion'] ?? date('Y-m-d'))) . '</div></div>';

    $html .= '<h3>Cliente</h3><p><strong>' . htmlspecialchars($pedido['cliente_nombre'] ?? '') . '</strong><br>' . htmlspecialchars($pedido['cliente_email'] ?? '') . '<br>' . htmlspecialchars($pedido['cliente_telefono'] ?? '') . '</p>';

    $html .= '<h3>Dirección de envío</h3><p>' . htmlspecialchars($pedido['cliente_direccion'] ?? '') . '</p>';

    $html .= '<h3>Productos</h3><table><thead><tr><th>Producto</th><th style="text-align:center">Cantidad</th><th style="text-align:right">Precio</th><th style="text-align:right">Total</th></tr></thead><tbody>';

    $total = 0;
    foreach ($items as $it) {
        $sub = ($it['precio'] ?? 0) * ($it['cantidad'] ?? 1);
        $total += $sub;
        $html .= '<tr><td>' . htmlspecialchars($it['producto_nombre'] ?? 'Producto') . '</td><td style="text-align:center">' . intval($it['cantidad']) . '</td><td style="text-align:right">Bs. ' . number_format($it['precio'] ?? 0,2) . '</td><td style="text-align:right">Bs. ' . number_format($sub,2) . '</td></tr>';
    }

    $html .= '</tbody></table>';

    $html .= '<div style="text-align:right;margin-top:15px"><strong>Total: Bs. ' . number_format($total,2) . '</strong></div>';

    $html .= '<div style="margin-top:30px">Codigo de rastreo: <strong>' . $tracking_code . '</strong></div>';

    $html .= '<div style="margin-top:30px;font-size:12px;color:#666">' . TIENDA_NOMBRE . ' - ' . TIENDA_TELEFONO . ' - ' . TIENDA_EMAIL . '</div>';

    $html .= '</body></html>';

    // Generar PDF con dompdf
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Enviar PDF al navegador
    $pdfOutput = $dompdf->output();
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="factura_' . str_pad($order_id,6,'0',STR_PAD_LEFT) . '.pdf"');
    echo $pdfOutput;

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error generando PDF: ' . $e->getMessage()]);
}
