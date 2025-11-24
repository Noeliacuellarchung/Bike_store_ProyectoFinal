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
    // Si el pedido no trae un total (campo puede tener otro nombre o no existir), calcularlo sumando los items
    $itemsTotal = 0;
    foreach ($items as $it) {
        $precio = isset($it['precio']) ? floatval($it['precio']) : 0;
        $cantidad = isset($it['cantidad']) ? intval($it['cantidad']) : 0;
        $itemsTotal += $precio * $cantidad;
    }
    if (!isset($pedido['total']) || $pedido['total'] === null || $pedido['total'] === '' || !is_numeric($pedido['total']) || floatval($pedido['total']) == 0) {
        $pedido['total'] = $itemsTotal;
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

    // Generar código de rastreo único si no existe
    $tracking_code = 'TRACK-' . strtoupper(substr(md5($order_id . $pedido['fecha_creacion']), 0, 12));

} catch (Exception $e) {
    header('Location: tienda.php');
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
                <p class="mb-0"><strong><?= htmlspecialchars($pedido['cliente_nombre']) ?></strong></p>
                <p class="mb-0"><?= htmlspecialchars($pedido['cliente_email']) ?></p>
                <p class="mb-0"><?= htmlspecialchars($pedido['cliente_telefono']) ?></p>
            </div>
            <div class="col-md-6 text-end">
                <p class="mb-2">
                    <strong>Fecha de Emisión:</strong><br>
                    <?= date('d/m/Y', strtotime($pedido['fecha_creacion'])) ?>
                </p>
                <p class="mb-0">
                    <strong>Fecha de Vencimiento:</strong><br>
                    <?= date('d/m/Y', strtotime($pedido['fecha_creacion'] . ' +30 days')) ?>
                </p>
            </div>
        </div>

        <!-- Dirección de envío -->
        <div class="row mb-4 pb-4 border-bottom">
            <div class="col-md-6">
                <h6 class="text-muted">DIRECCIÓN DE ENVÍO</h6>
                <p class="mb-0"><strong><?= htmlspecialchars($pedido['cliente_direccion']) ?></strong></p>
                <p class="mb-0"><?= htmlspecialchars($pedido['cliente_nombre']) ?></p>
            </div>
            <div class="col-md-6 text-end">
                <h6 class="text-muted">MÉTODO DE PAGO</h6>
                <p class="mb-0"><strong><?= ucfirst(str_replace('_', ' ', $pedido['metodo_pago'])) ?></strong></p>
            </div>
        </div>

        <!-- Información de Rastreo -->
        <div class="row mb-4 pb-4 border-bottom">
            <div class="col-md-6">
                <h6 class="text-muted">CÓDIGO DE RASTREO</h6>
                <p class="mb-0"><strong><?= $tracking_code ?></strong></p>
                <p class="small text-muted mb-0">Usa este código para seguir tu pedido</p>
            </div>
            <div class="col-md-6 text-end">
                <h6 class="text-muted">ESTADO DEL PEDIDO</h6>
                <p class="mb-0">
                    <span class="badge bg-warning text-dark" style="font-size: 0.9rem;">
                        <i class="bi bi-hourglass-split me-1"></i>
                        <?= ucfirst($pedido['estado']) ?>
                    </span>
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
                        <td><?= htmlspecialchars($item['producto_nombre'] ?? 'Producto') ?></td>
                        <td class="text-center"><?= $item['cantidad'] ?></td>
                        <td class="text-end">Bs. <?= number_format($item['precio'], 2) ?></td>
                        <td class="text-end">Bs. <?= number_format($item['precio'] * $item['cantidad'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totales -->
        <div class="row">
            <div class="col-md-6">
                <div class="card bg-light">
                    <div class="card-body">
                        <h6 class="card-title text-muted">NOTAS</h6>
                        <p class="card-text small">Gracias por tu compra. Si tienes alguna pregunta sobre esta factura, por favor contáctanos.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="total-section">
                    <div class="row mb-3">
                        <div class="col-6 text-end">
                            <strong>Subtotal:</strong>
                        </div>
                        <div class="col-6 text-end">
                            Bs. <?= number_format($pedido['total'], 2) ?>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6 text-end">
                            <strong>Envío:</strong>
                        </div>
                        <div class="col-6 text-end">
                            Bs. 0.00
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-6 text-end">
                            <strong>Impuesto (0%):</strong>
                        </div>
                        <div class="col-6 text-end">
                            Bs. 0.00
                        </div>
                    </div>
                    <hr class="my-3">
                    <div class="row">
                        <div class="col-6 text-end">
                            <strong class="total-final">TOTAL A PAGAR:</strong>
                        </div>
                        <div class="col-6 text-end">
                            <strong class="total-final">Bs. <?= number_format($pedido['total'], 2) ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer de factura -->
        <div class="mt-5 pt-4 border-top">
            <h6 class="text-muted fw-bold mb-3">TÉRMINOS Y CONDICIONES DE DEVOLUCIÓN</h6>
            <ul class="small text-muted" style="font-size: 0.85rem;">
                <li><strong>Período de devolución:</strong> 30 días desde la fecha de compra</li>
                <li><strong>Condición:</strong> El producto debe estar en perfecto estado sin signos de uso</li>
                <li><strong>Embalaje:</strong> Debe venir en su empaque original</li>
                <li><strong>Pruebas:</strong> No se aceptan devoluciones de productos probados o dañados por mala manipulación</li>
                <li><strong>Proceso:</strong> Contacta a <?= TIENDA_EMAIL ?> para iniciar el proceso de devolución</li>
                <li><strong>Reembolso:</strong> Se procesará en 5-7 días hábiles después de la aprobación</li>
            </ul>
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
    </div>

    <!-- Botones de acción (no print) -->
    <div class="no-print">
        <div class="d-flex justify-content-center gap-2 py-4">
            <button id="btnDescargarPDF" class="btn btn-success">
                <i class="bi bi-file-pdf me-2"></i>Descargar PDF
            </button>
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
</body>
</html>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Descargar PDF
document.addEventListener('DOMContentLoaded', function() {
    const btnPDF = document.getElementById('btnDescargarPDF');
    if (!btnPDF) return;

    btnPDF.addEventListener('click', async function() {
        const orderId = new URLSearchParams(window.location.search).get('order_id');
        btnPDF.disabled = true;
        const original = btnPDF.innerHTML;
        btnPDF.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>Generando...';

        // Intentar servidor first
        try {
            const res = await fetch('api/generar_pdf_dompdf.php?order_id=' + orderId, { method: 'GET' });
            const contentType = res.headers.get('content-type') || '';
            if (contentType.includes('application/pdf')) {
                const blob = await res.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'factura_' + String(orderId).padStart(6, '0') + '.pdf';
                document.body.appendChild(a);
                a.click();
                a.remove();
                window.URL.revokeObjectURL(url);
                btnPDF.disabled = false;
                btnPDF.innerHTML = original;
                return;
            }
            const text = await res.text();
            try { JSON.parse(text); } catch(e) { /* ignore */ }
        } catch (err) {
            console.warn('Error intentando generar PDF server-side:', err);
        }

        // Fallback cliente
        try {
            const r2 = await fetch('api/generar_pdf.php?order_id=' + orderId);
            const data = await r2.json();
            if (data.success) {
                const element = document.createElement('div');
                element.innerHTML = data.html;
                await new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
                    script.onload = () => {
                        const opt = {
                            margin: 10,
                            filename: data.filename,
                            image: { type: 'jpeg', quality: 0.98 },
                            html2canvas: { scale: 2 },
                            jsPDF: { orientation: 'portrait', unit: 'mm', format: 'a4' }
                        };
                        html2pdf().set(opt).from(element).save().then(resolve).catch(reject);
                    };
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            } else {
                alert('Error generando PDF: ' + (data.error || 'Desconocido'));
            }
        } catch (err) {
            console.error('Fallback cliente error:', err);
            alert('Error al generar PDF');
        }

        btnPDF.disabled = false;
        btnPDF.innerHTML = original;
    });
});
</script>
</html>
