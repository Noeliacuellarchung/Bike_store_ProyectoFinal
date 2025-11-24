// Carrito de Compras - JavaScript

class Carrito {
    constructor() {
        this.carrito = this.obtenerDelStorage();
        this.actualizarContador();
    }

    // Obtener carrito del localStorage
    obtenerDelStorage() {
        const stored = localStorage.getItem('carrito');
        return stored ? JSON.parse(stored) : {};
    }

    // Guardar carrito en localStorage
    guardarEnStorage() {
        localStorage.setItem('carrito', JSON.stringify(this.carrito));
        this.actualizarContador();
        // Devolver la promesa de sincronización para que el caller pueda esperarla
        return this.syncWithServer().catch(err => {
            console.warn('Sync carrito error:', err);
            // No volver a lanzar para que la UX no falle
            return null;
        });
    }

    // Sincronizar carrito con servidor (guarda en $_SESSION['carrito'])
    async syncWithServer() {
        try {
            const url = '/bike_storev1/api/sync_cart.php';
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(this.carrito)
            });

            // Intentar parsear respuesta JSON (no obligatorio para funcionamiento)
            if (res.ok) {
                try { const data = await res.json(); return data; } catch(e) { return null; }
            } else {
                const text = await res.text();
                throw new Error('HTTP ' + res.status + ': ' + text);
            }
        } catch (e) {
            // No bloquear la UX si falla la sincronización; solo log
            console.error('Error sincronizando carrito con el servidor:', e);
            throw e;
        }
    }

    // Agregar producto al carrito
    async agregar(producto) {
        const id = producto.id;
        // Debug: log current value before change
        try {
            console.groupCollapsed('miCarrito.agregar - debug id=' + id);
            console.log('before (localStorage)', JSON.parse(localStorage.getItem('carrito') || '{}')[id]);
        } catch(e) { /* ignore */ }

        if (this.carrito[id]) {
            // Si ya existe, incrementar cantidad
            this.carrito[id].cantidad += producto.cantidad;
        } else {
            // Si no existe, agregarlo
            this.carrito[id] = {
                id: producto.id,
                nombre: producto.nombre,
                price: producto.price,
                image: producto.image,
                cantidad: producto.cantidad
            };
        }

        await this.guardarEnStorage();

        try {
            console.log('after (local this.carrito)', this.carrito[id]);
            // fetch server session representation for quick debug (non-blocking)
            fetch('/bike_storev1/api/debug_cart.php').then(r=>r.json()).then(d=>console.log('server session', d.session_cart[id])).catch(()=>{});
            console.groupEnd();
        } catch(e) { /* ignore */ }

        this.mostrarNotificacion('Producto agregado al carrito');
    }

    // Eliminar producto del carrito
    async eliminar(id) {
        // Eliminar localmente
        delete this.carrito[id];
        // Intentar eliminar en sesión mediante endpoint específico
        try {
            const form = new URLSearchParams();
            form.append('id', id);
            const res = await fetch('/bike_storev1/api/remove_item.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: form.toString()
            });
            if (res.ok) {
                try { const data = await res.json(); /* use data if needed */ } catch (e) { }
                // guardar localStorage igualmente
                localStorage.setItem('carrito', JSON.stringify(this.carrito));
                this.actualizarContador();
                return;
            }
        } catch (e) {
            console.warn('remove_item endpoint failed, falling back to full sync', e);
        }

        // Fallback: sincronizar todo
        await this.guardarEnStorage();
    }

    // Actualizar cantidad de producto
    async actualizar(id, cantidad) {
        if (this.carrito[id]) {
            if (cantidad <= 0) {
                await this.eliminar(id);
            } else {
                this.carrito[id].cantidad = cantidad;
                await this.guardarEnStorage();
            }
        }
    }

    // Limpiar carrito
    async limpiar() {
        if (confirm('¿Está seguro que desea limpiar el carrito?')) {
            this.carrito = {};
            // Intentar limpiar en sesión mediante endpoint específico
            try {
                const res = await fetch('/bike_storev1/api/clear_cart.php', { method: 'POST' });
                if (res.ok) {
                    try { const data = await res.json(); } catch(e) {}
                    localStorage.setItem('carrito', JSON.stringify(this.carrito));
                    this.actualizarContador();
                    location.reload();
                    return;
                }
            } catch (e) {
                console.warn('clear_cart endpoint failed, falling back to full sync', e);
            }

            // Fallback: sincronizar todo
            await this.guardarEnStorage();
            location.reload();
        }
    }

    // Obtener cantidad total de items
    getCantidadTotal() {
        return Object.values(this.carrito).reduce((total, item) => total + item.cantidad, 0);
    }

    // Obtener total del carrito
    getTotal() {
        return Object.values(this.carrito).reduce((total, item) => total + (item.price * item.cantidad), 0);
    }

    // Actualizar contador en navbar
    actualizarContador() {
        const contador = this.getCantidadTotal();
        const badge = document.getElementById('carrito-contador');
        if (badge) {
            if (contador > 0) {
                badge.textContent = contador;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }
    }

    // Mostrar notificación
    mostrarNotificacion(mensaje) {
        // Crear alerta Bootstrap
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-success alert-dismissible fade show position-fixed';
        alertDiv.style.top = '80px';
        alertDiv.style.right = '20px';
        alertDiv.style.zIndex = '9999';
        alertDiv.innerHTML = `
            ${mensaje}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(alertDiv);

        // Auto-eliminar después de 3 segundos
        setTimeout(() => alertDiv.remove(), 3000);
    }
}

// Instanciar carrito global
const miCarrito = new Carrito();

// Event Listeners - Agregar al carrito (en tienda.php)
document.addEventListener('DOMContentLoaded', function() {
    // Botones de agregar al carrito
    document.querySelectorAll('.agregar-carrito').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            if (e && e.preventDefault) e.preventDefault();
            // Prevent double clicks: disable button while processing
            if (this.dataset.adding === '1') return;
            this.dataset.adding = '1';
            this.disabled = true;
            const productId = this.dataset.productId;
            const productName = this.dataset.productName;
            const productPrice = parseFloat(this.dataset.productPrice);
            const productImage = this.dataset.productImage;
            
            // Obtener cantidad del input
            const cantidadInput = this.closest('.input-group').querySelector('.cantidad-input');
            const cantidad = parseInt(cantidadInput.value) || 1;

            // Agregar al carrito (esperar sincronización)
            try {
                await miCarrito.agregar({
                id: productId,
                nombre: productName,
                price: productPrice,
                image: productImage,
                cantidad: cantidad
                });
            } finally {
                // Resetear input
                cantidadInput.value = 1;
                // Re-enable button
                delete this.dataset.adding;
                this.disabled = false;
            }
        });
    });

    // Botones de eliminar del carrito (en carrito.php)
    document.querySelectorAll('.eliminar-item').forEach(btn => {
        btn.addEventListener('click', async function() {
            const productId = this.dataset.productId;
            if (confirm('¿Desea eliminar este producto del carrito?')) {
                await miCarrito.eliminar(productId);
                location.reload();
            }
        });
    });

    // Actualizar cantidad en carrito.php
    document.querySelectorAll('.actualizar-cantidad').forEach(input => {
        input.addEventListener('change', async function() {
            const productId = this.dataset.productId;
            const cantidad = parseInt(this.value) || 1;
            await miCarrito.actualizar(productId, cantidad);
            location.reload();
        });
    });

    // Limpiar carrito
    const btnLimpiar = document.getElementById('limpiar-carrito');
    if (btnLimpiar) {
        btnLimpiar.addEventListener('click', async () => { await miCarrito.limpiar(); });
    }

    // Debug: Reset carrito (limpia sesión y localStorage)
    const btnReset = document.getElementById('reset-carrito');
    if (btnReset) {
        btnReset.addEventListener('click', async function() {
            if (!confirm('Resetear carrito en servidor y en localStorage?')) return;
            try {
                // Intentar limpiar sesión en servidor
                await fetch('/bike_storev1/api/clear_cart.php', { method: 'POST' });
            } catch (e) {
                console.warn('clear_cart endpoint failed', e);
            }
            // Limpiar localStorage
            localStorage.removeItem('carrito');
            // Actualizar contador visual
            try { document.getElementById('carrito-contador').style.display = 'none'; } catch(e) {}
            location.reload();
        });
    }
});
