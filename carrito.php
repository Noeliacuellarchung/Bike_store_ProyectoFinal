<?php
require_once('config/db.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Obtener carrito de la sesión
$carrito = $_SESSION['carrito'] ?? [];
$total = 0;
$cantidad_items = 0;

foreach ($carrito as $item) {
    $subtotal = $item['price'] * $item['cantidad'];
    $total += $subtotal;
    $cantidad_items += $item['cantidad'];
}
?>

<?php include_once('includes/header.php'); ?>

<div class="container-fluid py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-5">Carrito de Compras</h1>

        <div class="row g-4">
            <!-- Lista de items -->
            <div class="col-lg-8">
                <?php if (count($carrito) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Producto</th>
                                    <th>Precio</th>
                                    <th>Cantidad</th>
                                    <th>Subtotal</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="carrito-tbody">
                                <?php foreach ($carrito as $id => $item): ?>
                                    <?php $subtotal = $item['price'] * $item['cantidad']; ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if (!empty($item['image'])):
                                                    // Normalizar ruta de imagen para mostrar correctamente desde cualquier ubicación
                                                    $rawImg = $item['image'];
                                                    if (strpos($rawImg, '../') === 0) {
                                                        $imgSrc = preg_replace('#^\.\./+#', '/bike_storev1/', $rawImg);
                                                    } elseif (strpos($rawImg, 'uploads/') === 0) {
                                                        $imgSrc = '/bike_storev1/' . ltrim($rawImg, '/');
                                                    } else {
                                                        $imgSrc = $rawImg;
                                                    }
                                                ?>
                                                    <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($item['nombre']) ?>" 
                                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?= htmlspecialchars($item['nombre']) ?></strong>
                                                </div>
                                            </div>
                                        </td>
                                        <td>Bs. <?= number_format($item['price'], 2) ?></td>
                                        <td>
                                            <input type="number" class="form-control actualizar-cantidad" 
                                                   value="<?= $item['cantidad'] ?>" min="1" max="999"
                                                   data-product-id="<?= $id ?>">
                                        </td>
                                        <td>
                                            <strong>Bs. <?= number_format($subtotal, 2) ?></strong>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-danger eliminar-item" 
                                                    data-product-id="<?= $id ?>">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Botones de acción -->
                    <div class="d-flex gap-2 mb-4">
                        <a href="tienda.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Seguir comprando
                        </a>
                        <button class="btn btn-outline-danger" id="limpiar-carrito">
                            <i class="bi bi-trash me-2"></i>Limpiar carrito
                        </button>
                        <button class="btn btn-outline-warning" id="reset-carrito" title="Reset debug: limpia sesión y localStorage">
                            <i class="bi bi-arrow-counterclockwise me-2"></i>Reset carrito
                        </button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center py-5">
                        <i class="bi bi-cart-x fs-1 mb-3 d-block"></i>
                        <p class="mb-3">Tu carrito está vacío</p>
                        <a href="tienda.php" class="btn btn-primary">Ir a Tienda</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Resumen del carrito -->
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Resumen del Pedido</h5>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Cantidad de items:</span>
                            <strong id="res-cantidad-items"><?= $cantidad_items ?></strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Subtotal:</span>
                            <strong id="res-subtotal">Bs. <?= number_format($total, 2) ?></strong>
                        </div>

                        <div class="d-flex justify-content-between mb-3">
                            <span>Envío:</span>
                            <strong class="text-success">Gratis</strong>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-4">
                            <h5>Total:</h5>
                            <h4 id="res-total" class="text-primary fw-bold">Bs. <?= number_format($total, 2) ?></h4>
                        </div>

                        <div id="checkout-container">
                            <?php if (count($carrito) > 0): ?>
                                <div class="d-grid gap-2">
                                    <a id="btn-checkout" href="checkout.php" class="btn btn-success btn-lg">
                                        <i class="bi bi-credit-card me-2"></i>Proceder a Pagar
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="d-grid gap-2">
                                    <button id="btn-checkout" class="btn btn-success btn-lg" disabled>
                                        Proceder a Pagar
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>

<script src="/bike_storev1/assets/js/carrito.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Si el servidor no tiene carrito en sesión, intentar cargar desde localStorage
    var serverHasCart = <?= (count($carrito) > 0) ? 'true' : 'false' ?>;
    if (serverHasCart) return;

    var stored = localStorage.getItem('carrito');
    if (!stored) return;

    try {
        var clientCart = JSON.parse(stored);
        var tbody = document.getElementById('carrito-tbody');
        var cantidadTotal = 0;
        var subtotalTotal = 0;

        // Vaciar tbody por si
        tbody.innerHTML = '';

        Object.keys(clientCart).forEach(function(key) {
            var item = clientCart[key];
            var precio = parseFloat(item.price) || 0;
            var cantidad = parseInt(item.cantidad) || 0;
            var subtotal = precio * cantidad;
            cantidadTotal += cantidad;
            subtotalTotal += subtotal;

            // Normalizar ruta de imagen en cliente (soporta '../uploads/' y 'uploads/')
            var image_html = '';
            if (item.image) {
                var raw = item.image;
                var image_url = raw;
                if (raw.indexOf('../') === 0) {
                    image_url = raw.replace(/^(\.\.\/)+/, '/bike_storev1/');
                } else if (raw.indexOf('uploads/') === 0) {
                    image_url = '/bike_storev1/' + raw.replace(/^\/+/, '');
                }
                image_html = '<img src="' + image_url + '" alt="' + (item.nombre||'') + '" style="width: 60px; height: 60px; object-fit: cover; border-radius: 5px;">';
            }

            var tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <div class="d-flex align-items-center gap-3">
                        ${image_html}
                        <div><strong>${item.nombre || ''}</strong></div>
                    </div>
                </td>
                <td>Bs. ${precio.toFixed(2)}</td>
                <td>
                    <input type="number" class="form-control actualizar-cantidad" value="${cantidad}" min="1" max="999" data-product-id="${key}">
                </td>
                <td>
                    <strong>Bs. ${subtotal.toFixed(2)}</strong>
                </td>
                <td>
                    <button class="btn btn-sm btn-danger eliminar-item" data-product-id="${key}">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);
        });

        // Actualizar resumen
        document.getElementById('res-cantidad-items').textContent = cantidadTotal;
        document.getElementById('res-subtotal').textContent = 'Bs. ' + subtotalTotal.toFixed(2);
        document.getElementById('res-total').textContent = 'Bs. ' + subtotalTotal.toFixed(2);

        // Habilitar checkout: primero sincronizar el carrito con la sesión en el servidor
        var checkoutContainer = document.getElementById('checkout-container');
        if (cantidadTotal > 0) {
            // Mostrar botón deshabilitado con spinner mientras sincronizamos
            checkoutContainer.innerHTML = '<div class="d-grid gap-2"><button id="btn-checkout" class="btn btn-success btn-lg" disabled><span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Sincronizando...</button></div>';

            fetch('api/sync_cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(clientCart)
            })
            .then(function(res){ return res.json(); })
            .then(function(resp){
                if (resp && resp.success) {
                    checkoutContainer.innerHTML = '<div class="d-grid gap-2"><a id="btn-checkout" href="checkout.php" class="btn btn-success btn-lg"><i class="bi bi-credit-card me-2"></i>Proceder a Pagar</a></div>';
                } else {
                    checkoutContainer.innerHTML = '<div class="alert alert-warning">No se pudo sincronizar el carrito con el servidor. Intenta recargar la página.</div>';
                    console.warn('sync_cart failed', resp);
                }
            })
            .catch(function(err){
                checkoutContainer.innerHTML = '<div class="alert alert-danger">Error sincronizando carrito.</div>';
                console.error('Error sincronizando carrito', err);
            });
        }

        // Re-attach event listeners for botones generados dinámicamente
        // Eliminar
        document.querySelectorAll('.eliminar-item').forEach(function(btn){
            btn.addEventListener('click', async function(){
                var productId = this.dataset.productId;
                if (confirm('¿Desea eliminar este producto del carrito?')) {
                    await miCarrito.eliminar(productId);
                    location.reload();
                }
            });
        });

        // Actualizar cantidad
        document.querySelectorAll('.actualizar-cantidad').forEach(function(input){
            input.addEventListener('change', async function(){
                var productId = this.dataset.productId;
                var cantidad = parseInt(this.value) || 1;
                await miCarrito.actualizar(productId, cantidad);
                location.reload();
            });
        });

    } catch (e) {
        console.error('Error parsing carrito desde localStorage', e);
    }
});
</script>
