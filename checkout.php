<?php
require_once('config/db.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Obtener carrito de la sesión
$carrito = $_SESSION['carrito'] ?? [];

// Si el carrito está vacío, redirigir
if (empty($carrito)) {
    header('Location: carrito.php');
    exit();
}

// Calcular total
$total = 0;
$total_descuento = 0;
foreach ($carrito as $item) {
    $item_total = $item['price'] * $item['cantidad'];
    $total += $item_total;
    if (isset($item['discount']) && $item['discount'] > 0) {
        $total_descuento += ($item_total * ($item['discount'] / 100));
    }
}

// Obtener usuario logueado o datos del formulario
$usuario = $_SESSION['username'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// Si no está logueado, puede continuar como cliente
$cliente_nombre = isset($_POST['cliente_nombre']) ? $_POST['cliente_nombre'] : '';
$cliente_email = isset($_POST['cliente_email']) ? $_POST['cliente_email'] : '';
$cliente_telefono = isset($_POST['cliente_telefono']) ? $_POST['cliente_telefono'] : '';
$cliente_direccion = isset($_POST['cliente_direccion']) ? $_POST['cliente_direccion'] : '';
$metodo_pago = isset($_POST['metodo_pago']) ? $_POST['metodo_pago'] : 'efectivo';

?>

<?php include_once('includes/header.php'); ?>

<div class="container-fluid py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-5">Checkout</h1>

        <div class="row g-4">
            <!-- Formulario de Compra -->
            <div class="col-lg-8">
                <form method="POST" action="api/procesar_compra.php" class="needs-validation" novalidate id="formCheckout">
                    
                    <!-- Datos del Cliente -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person me-2"></i>Datos del Cliente</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nombre Completo <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="cliente_nombre" 
                                           value="<?= htmlspecialchars($cliente_nombre ?: $usuario) ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa tu nombre completo.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" name="cliente_email" 
                                           value="<?= htmlspecialchars($cliente_email) ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa un email válido.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Teléfono <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control" name="cliente_telefono" 
                                           value="<?= htmlspecialchars($cliente_telefono) ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa tu teléfono.</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Dirección <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="cliente_direccion" 
                                           value="<?= htmlspecialchars($cliente_direccion) ?>" required>
                                    <div class="invalid-feedback">Por favor ingresa tu dirección.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Método de Pago -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-credit-card me-2"></i>Método de Pago</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <!-- Transferencia Bancaria -->
                                <div class="col-md-6">
                                    <div class="card border-2 metodo-pago" data-metodo="transferencia">
                                        <div class="card-body p-3">
                                            <input type="radio" name="metodo_pago" value="transferencia" id="metodo_transferencia" class="form-check-input me-2">
                                            <label for="metodo_transferencia" class="form-check-label fw-bold">
                                                <i class="bi bi-bank me-2"></i>Transferencia Bancaria
                                            </label>
                                            <p class="small text-muted mt-2 mb-0">Gratis • Verifica los datos bancarios</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Wallet QR -->
                                <div class="col-md-6">
                                    <div class="card border-2 metodo-pago" data-metodo="wallet_qr">
                                        <div class="card-body p-3">
                                            <input type="radio" name="metodo_pago" value="wallet_qr" id="metodo_wallet" class="form-check-input me-2">
                                            <label for="metodo_wallet" class="form-check-label fw-bold">
                                                <i class="bi bi-qr-code me-2"></i>Carteras Electrónicas (QR)
                                            </label>
                                            <p class="small text-muted mt-2 mb-0">Rápido y seguro • Múltiples opciones</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Débito Automático -->
                                <div class="col-md-6">
                                    <div class="card border-2 metodo-pago" data-metodo="debito">
                                        <div class="card-body p-3">
                                            <input type="radio" name="metodo_pago" value="debito" id="metodo_debito" class="form-check-input me-2">
                                            <label for="metodo_debito" class="form-check-label fw-bold">
                                                <i class="bi bi-credit-card me-2"></i>Débito Automático
                                            </label>
                                            <p class="small text-muted mt-2 mb-0">Desde tu cuenta • Automático</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Efectivo -->
                                <div class="col-md-6">
                                    <div class="card border-2 metodo-pago active" data-metodo="efectivo">
                                        <div class="card-body p-3">
                                            <input type="radio" name="metodo_pago" value="efectivo" id="metodo_efectivo" class="form-check-input me-2" checked>
                                            <label for="metodo_efectivo" class="form-check-label fw-bold">
                                                <i class="bi bi-cash-coin me-2"></i>Efectivo
                                            </label>
                                            <p class="small text-muted mt-2 mb-0">Paga al recibir • Sin comisión</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Información adicional por método -->
                            <div id="info-metodo" class="mt-4 alert alert-info">
                                <p class="mb-0">
                                    <i class="bi bi-info-circle me-2"></i>
                                    <strong>Efectivo:</strong> Paga cuando recibas tu pedido. Sin gastos adicionales.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Términos y Condiciones -->
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="terminos" name="terminos" required>
                        <label class="form-check-label" for="terminos">
                            Acepto los <a href="#" class="text-decoration-none">términos y condiciones</a> 
                            y la <a href="#" class="text-decoration-none">política de privacidad</a>
                        </label>
                        <div class="invalid-feedback">Debes aceptar los términos y condiciones.</div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="d-flex gap-2">
                        <a href="carrito.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Volver al Carrito
                        </a>
                        <button type="submit" class="btn btn-success btn-lg flex-grow-1" id="btnConfirmar">
                            <i class="bi bi-check-circle me-2"></i>Confirmar Compra
                        </button>
                    </div>
                </form>
            </div>

            <!-- Resumen del Pedido -->
            <div class="col-lg-4">
                <div class="card shadow-sm sticky-top" style="top: 100px;">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Resumen del Pedido</h5>

                        <!-- Items del carrito -->
                        <div class="resumen-items" style="max-height: 300px; overflow-y: auto; margin-bottom: 1.5rem;">
                            <?php foreach ($carrito as $item): ?>
                                <div class="d-flex justify-content-between align-items-start mb-3 pb-3 border-bottom">
                                    <div>
                                        <p class="fw-bold mb-1"><?= htmlspecialchars($item['nombre']) ?></p>
                                        <small class="text-muted">Cantidad: <?= $item['cantidad'] ?></small>
                                    </div>
                                    <div class="text-end">
                                        <p class="mb-1">Bs. <?= number_format($item['price'] * $item['cantidad'], 2) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Totales -->
                        <div class="border-top pt-3">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <strong>Bs. <?= number_format($total, 2) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Envío:</span>
                                <strong class="text-success">Gratis</strong>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between">
                                <h5 class="fw-bold">Total:</h5>
                                <h4 class="text-primary fw-bold">Bs. <?= number_format($total, 2) ?></h4>
                            </div>
                        </div>

                        <!-- Info seguridad -->
                        <div class="alert alert-light mt-4 text-center border">
                            <i class="bi bi-shield-check text-success me-2"></i>
                            <small>Transacción segura y encriptada</small>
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
    const metodoPagoRadios = document.querySelectorAll('input[name="metodo_pago"]');
    const metodoPagoCards = document.querySelectorAll('.metodo-pago');
    const infoMetodo = document.getElementById('info-metodo');
    const form = document.getElementById('formCheckout');
    const btnConfirmar = document.getElementById('btnConfirmar');

    const infoMetodos = {
        'transferencia': '<i class="bi bi-info-circle me-2"></i><strong>Transferencia Bancaria:</strong> Realiza una transferencia a nuestras cuentas bancarias. Te enviaremos los detalles por email.',
        'wallet_qr': '<i class="bi bi-info-circle me-2"></i><strong>Carteras Electrónicas:</strong> Escanea el código QR con tu billetera digital (PayPal, Google Pay, etc.).',
        'debito': '<i class="bi bi-info-circle me-2"></i><strong>Débito Automático:</strong> Se cobrará automáticamente de tu cuenta bancaria registrada.',
        'efectivo': '<i class="bi bi-info-circle me-2"></i><strong>Efectivo:</strong> Paga cuando recibas tu pedido. Sin gastos adicionales.'
    };

    // Cambiar selección visual y info
    metodoPagoRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            metodoPagoCards.forEach(card => card.classList.remove('active'));
            this.closest('.metodo-pago').classList.add('active');
            
            const metodo = this.value;
            infoMetodo.innerHTML = infoMetodos[metodo];
        });
    });

    // Manejo del envío del formulario
    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        // Validación del formulario
        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            return;
        }

        // Desabilitar botón durante envío
        btnConfirmar.disabled = true;
        btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Procesando...';
        
        let response;
        try {
            // Antes de enviar, asegurarnos de que el servidor tenga el carrito en sesión
            try {
                const stored = localStorage.getItem('carrito');
                if (stored) {
                    await fetch('api/sync_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: stored
                    });
                }
            } catch (syncErr) {
                console.warn('No se pudo sincronizar carrito antes de procesar:', syncErr);
                // Continuar de todas formas
            }

            // Crear FormData
            const formData = new FormData(form);

            // Enviar mediante AJAX
            response = await fetch('api/procesar_compra.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                window.location.href = data.redirect;
            } else {
                alert('Error: ' + data.error + '\n\n' + (data.detalles ? (Array.isArray(data.detalles) ? data.detalles.join('\n') : data.detalles) : ''));
                btnConfirmar.disabled = false;
                btnConfirmar.innerHTML = '<i class="bi bi-check-circle me-2"></i>Confirmar Compra';
            }
        } catch (error) {
            console.error('Error al procesar la compra:', error);
            let responseText = 'No se pudo obtener respuesta del servidor.';
            if (response) {
                try {
                    responseText = await response.text();
                } catch (e) {
                    responseText = 'La respuesta del servidor no pudo ser leída como texto.';
                }
            }
            
            console.error('Respuesta del servidor:', responseText);
            alert('Ocurrió un error inesperado al procesar la compra. Por favor, revisa la consola del navegador (F12) para más detalles técnicos.');

            btnConfirmar.disabled = false;
            btnConfirmar.innerHTML = '<i class="bi bi-check-circle me-2"></i>Confirmar Compra';
        }
    });
});
</script>

<style>
.metodo-pago {
    cursor: pointer;
    transition: all 0.3s ease;
    border-color: #dee2e6 !important;
}

.metodo-pago:hover {
    border-color: #0d6efd !important;
    box-shadow: 0 0 10px rgba(13, 110, 253, 0.2);
}

.metodo-pago.active {
    border-color: #0d6efd !important;
    background-color: #f0f4ff;
}

.metodo-pago input[type="radio"] {
    cursor: pointer;
}

.metodo-pago label {
    cursor: pointer;
    margin-bottom: 0;
}
</style>
