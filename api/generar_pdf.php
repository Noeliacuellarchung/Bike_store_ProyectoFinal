<?php
require_once(__DIR__ . '/../config/db.php');
require_once('../config/constants.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Obtener order_id
$order_id = $_GET['order_id'] ?? $_POST['order_id'] ?? null;

if (!$order_id || !is_numeric($order_id)) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Order ID inválido']);
    exit();
}

// Obtener datos del pedido
try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pedido) {
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit();
    }

    // Obtener items del pedido
    $stmt = $pdo->prepare("
        SELECT oi.*, p.nombre as producto_nombre 
        FROM order_items oi
        LEFT JOIN productos p ON oi.producto_id = p.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Generar código de rastreo
    $tracking_code = 'TRACK-' . strtoupper(substr(md5($order_id . $pedido['fecha_creacion']), 0, 12));

    // Generar HTML para el PDF
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
            .header { border-bottom: 3px solid #0d6efd; padding-bottom: 20px; margin-bottom: 30px; }
            .title { font-size: 28px; font-weight: bold; color: #0d6efd; }
            .section { margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; }
            th { background-color: #f0f0f0; padding: 10px; text-align: left; font-weight: bold; border-bottom: 1px solid #ddd; }
            td { padding: 10px; border-bottom: 1px solid #eee; }
            .total { font-weight: bold; }
            .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="title">' . TIENDA_NOMBRE . ' - FACTURA</div>
            <div>#' . str_pad($order_id, 6, '0', STR_PAD_LEFT) . ' del ' . date('d/m/Y', strtotime($pedido['fecha_creacion'])) . '</div>
        </div>

        <div class="section">
            <h4>CLIENTE</h4>
            <p>
                <strong>' . htmlspecialchars($pedido['cliente_nombre']) . '</strong><br>
                ' . htmlspecialchars($pedido['cliente_email']) . '<br>
                ' . htmlspecialchars($pedido['cliente_telefono']) . '
            </p>
        </div>

        <div class="section">
            <h4>DIRECCIÓN DE ENVÍO</h4>
            <p>' . htmlspecialchars($pedido['cliente_direccion']) . '</p>
        </div>

        <div class="section">
            <h4>PRODUCTOS</h4>
            <table>
                <tr>
                    <th>Descripción</th>
                    <th style="text-align: center;">Cantidad</th>
                    <th style="text-align: right;">Precio Unitario</th>
                    <th style="text-align: right;">Total</th>
                </tr>';

    foreach ($items as $item) {
        $subtotal = $item['precio'] * $item['cantidad'];
        $html .= '
                <tr>
                    <td>' . htmlspecialchars($item['producto_nombre'] ?? 'Producto') . '</td>
                    <td style="text-align: center;">' . $item['cantidad'] . '</td>
                    <td style="text-align: right;">Bs. ' . number_format($item['precio'], 2) . '</td>
                    <td style="text-align: right;">Bs. ' . number_format($subtotal, 2) . '</td>
                </tr>';
    }

    $html .= '
            </table>
        </div>

        <div class="section" style="text-align: right;">
            <table style="width: 300px; margin-left: auto;">
                <tr>
                    <td><strong>Subtotal:</strong></td>
                    <td style="text-align: right;">Bs. ' . number_format($pedido['total'], 2) . '</td>
                </tr>
                <tr>
                    <td><strong>Envío:</strong></td>
                    <td style="text-align: right;">Gratis</td>
                </tr>
                <tr style="border-top: 2px solid #000;">
                    <td class="total"><strong>TOTAL:</strong></td>
                    <td style="text-align: right;" class="total"><strong>Bs. ' . number_format($pedido['total'], 2) . '</strong></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <p><strong>Código de Rastreo:</strong> ' . $tracking_code . '</p>
            <p><strong>Estado:</strong> ' . ucfirst($pedido['estado']) . '</p>
            <p><strong>Método de Pago:</strong> ' . ucfirst(str_replace('_', ' ', $pedido['metodo_pago'])) . '</p>
        </div>

        <div class="footer">
            <p>Factura generada automáticamente por ' . TIENDA_NOMBRE . '</p>
            <p>' . TIENDA_TELEFONO . ' | ' . TIENDA_EMAIL . '</p>
            <p>' . date('d/m/Y H:i:s') . '</p>
        </div>
    </body>
    </html>';

    // Retornar HTML como JSON
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'html' => $html,
        'filename' => 'factura_' . str_pad($order_id, 6, '0', STR_PAD_LEFT) . '.html'
    ]);

} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error procesando PDF: ' . $e->getMessage()]);
}
