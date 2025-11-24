# 🛒 CÓMO USAR FASE 2 - GUÍA DE USUARIO

## Para Clientes

### Paso 1: Navegar a la Tienda
1. Ingresa a `http://localhost/bike_storev1/tienda.php`
2. Verás todos los productos en formato tarjetas
3. Puedes filtrar por categoría usando los botones de arriba

### Paso 2: Agregar Productos al Carrito
1. En cada producto, selecciona la cantidad (mínimo 1)
2. Click en el botón **"Agregar al Carrito"**
3. Verás un toast de confirmación
4. El contador en la navbar se actualiza

### Paso 3: Ver el Carrito
1. Click en el icono de carrito (🛒) en la navbar
2. O ve directamente a `carrito.php`
3. Verás todos tus items con:
   - Imagen del producto
   - Nombre y precio
   - Cantidad (puedes modificar)
   - Subtotal de cada línea

### Paso 4: Modificar el Carrito
- **Cambiar cantidad**: Edita el número en el input y presiona Enter
- **Eliminar item**: Click en el botón "❌ Eliminar"
- **Vaciar carrito**: Click en "🗑️ Limpiar Carrito" (pide confirmación)
- **Volver a comprar**: Click en "Seguir Comprando"

### Paso 5: Ir al Checkout
1. Click en **"Proceder al Checkout"** (botón verde grande)
2. Serás redirigido a la página de pago

### Paso 6: Completar Datos en Checkout
La página de checkout tiene dos secciones:

#### A. DATOS DEL CLIENTE (Lado izquierdo)
Llena todos los campos marcados con * (requeridos):
- **Nombre Completo**: Tu nombre y apellido
- **Email**: Email válido (ej: juan@example.com)
- **Teléfono**: Tu teléfono de contacto
- **Dirección**: Dirección de entrega completa

**Validaciones:**
- ✅ Todos los campos son obligatorios
- ✅ El email debe ser válido
- ✅ La página mostrará errores si falta algo

#### B. MÉTODO DE PAGO (Lado izquierdo)
Selecciona UNO de los 4 métodos disponibles:

**💳 Transferencia Bancaria** (Nuevo)
- Realiza transferencia bancaria
- Los datos se enviarán por email
- Ideal para montos grandes
- Gratis

**📱 Carteras Electrónicas (QR)** (Nuevo)
- PayPal, Google Pay, Apple Pay, etc.
- Rápido y seguro
- Escanea código QR con tu billetera
- Gratis

**🏦 Débito Automático** (Nuevo)
- Se cobra automáticamente de tu cuenta
- Requiere vinculación previa
- Instantáneo
- Gratis

**💵 Efectivo** (Por defecto)
- Paga cuando recibas tu pedido
- Sin riesgos
- Gratis
- **Recomendado para primeras compras**

*Nota: La información del método seleccionado aparecerá en la confirmación*

#### C. RESUMEN DE PEDIDO (Panel derecho - Sticky)
Verás en tiempo real:
- Todos tus items con cantidad
- Subtotal de cada producto
- **Subtotal:** suma de todos los productos
- **Envío:** Gratis
- **TOTAL A PAGAR:** cantidad final

Este panel se queda visible al hacer scroll ⬇️

#### D. TÉRMINOS Y CONDICIONES
☑ Marca la casilla "Acepto los términos y condiciones" (requerido)

### Paso 7: Confirmar Compra
1. Click en el botón **"✓ Confirmar Compra"** (verde, lado inferior)
2. El botón mostrará un spinner mientras se procesa
3. La página se envía mediante AJAX (sin recargar)
4. Si todo está bien, serás redirigido automáticamente

### Paso 8: Página de Confirmación
Verás la confirmación de tu compra con:
- ✅ Banner verde "¡Pedido Confirmado!"
- **Número de Pedido:** #000001 (para futuras referencias)
- **Fecha y Hora** de creación
- **Datos del Cliente** que proporcionaste
- **Método de Pago** seleccionado
- **Estado:** Pendiente
- **Tabla de Productos** con cantidades y precios
- **Resumen de Totales**
- **Próximos Pasos** explicados

### Paso 9: Opciones Disponibles en Confirmación
Desde la página de confirmación puedes:

1. **Seguir Comprando** → Vuelve a tienda.php
2. **Ver Factura** → Abre factura.php (documento imprimible)
3. **Ver Mis Pedidos** → Historial de todos tus pedidos (solo si estás logueado)

### Paso 10: Ver tu Factura
1. Click en **"📄 Ver Factura"**
2. Se abre documento profesional con:
   - Logo y datos de la empresa
   - Número de factura y fecha
   - Tus datos de cliente
   - Tabla de productos comprados
   - Totales y subtotales
   - Información de contacto

#### Opciones en Factura:
- **Imprimir:** Ctrl+P o click en "Imprimir Factura"
- **Descargar como PDF:** (Próxima fase - aún no disponible)
- **Volver:** Regresa a confirmación

### Paso 11: Ver Tus Pedidos (Si estás logueado)
1. Click en el enlace **"Mis Pedidos"** en la navbar
2. O desde confirmación: click en **"Ver Mis Pedidos"**
3. Verás todas tus compras anteriores en tarjetas con:
   - Número de pedido
   - Fecha y hora
   - Estado (badge con color)
   - Método de pago usado
   - Dirección de envío
   - Total del pedido
   - Link "Ver Detalles" → vuelve a confirmación con ese pedido

---

## Para Administradores

### Ver Todos los Pedidos en BD
```sql
-- Ver todos los pedidos ordenados por fecha descendente
SELECT * FROM orders ORDER BY fecha_creacion DESC;

-- Ver pedidos de un cliente específico
SELECT * FROM orders WHERE customer_id = 5;

-- Ver pedidos por método de pago
SELECT metodo_pago, COUNT(*) as total FROM orders GROUP BY metodo_pago;

-- Ver pedidos pendientes
SELECT * FROM orders WHERE estado = 'pendiente';
```

### Actualizar Estado de Pedido
```sql
-- Cambiar estado de un pedido
UPDATE orders SET estado = 'procesando' WHERE id = 1;
UPDATE orders SET estado = 'enviado' WHERE id = 1;
UPDATE orders SET estado = 'entregado' WHERE id = 1;
UPDATE orders SET estado = 'cancelado' WHERE id = 1;
```

### Ver Items de un Pedido
```sql
-- Ver todos los items de un pedido
SELECT oi.*, p.nombre, p.precio 
FROM order_items oi
JOIN productos p ON oi.producto_id = p.id
WHERE oi.order_id = 1;

-- Total de ventas por producto
SELECT p.nombre, SUM(oi.cantidad) as vendidas 
FROM order_items oi
JOIN productos p ON oi.producto_id = p.id
GROUP BY oi.producto_id
ORDER BY vendidas DESC;
```

### Verificar Integridad de BD
```sql
-- Verificar que todos los order_items tengan un pedido válido
SELECT oi.* FROM order_items oi
LEFT JOIN orders o ON oi.order_id = o.id
WHERE o.id IS NULL;

-- Contar pedidos por estado
SELECT estado, COUNT(*) as cantidad FROM orders GROUP BY estado;

-- Total de ventas en dinero
SELECT SUM(total) as total_ventas FROM orders WHERE estado != 'cancelado';
```

---

## Pruebas Recomendadas

### Test 1: Compra Completa Normal
1. Ir a tienda → Agregar 2-3 productos
2. Ir a carrito → Verificar totales correctos
3. Checkout → Llenar datos
4. Elegir método "Efectivo" (default)
5. Confirmar → Ver confirmación

**Resultado esperado:** ✅ Pedido creado en BD, localStorage limpio

### Test 2: Validación de Formulario
1. Ir a checkout con carrito lleno
2. Dejar campos vacíos y hacer submit
3. Llenar solo algunos campos

**Resultado esperado:** ✅ Errores en rojo, sin procesar

### Test 3: Email Inválido
1. Formulario con email "algo@" (incompleto)
2. Hacer submit

**Resultado esperado:** ✅ Error de validación

### Test 4: Métodos de Pago
1. Checkout → Seleccionar cada método de pago
2. Verificar que el texto informativo cambia
3. Procesar con cada uno

**Resultado esperado:** ✅ Método guardado en BD correctamente

### Test 5: Carrito Vacío
1. Borrar todos los items del carrito
2. Intentar ir a checkout

**Resultado esperado:** ✅ Redirige a carrito.php (vacío)

### Test 6: Múltiples Pedidos
1. Hacer 3 compras diferentes como cliente logueado
2. Ir a "Mis Pedidos"

**Resultado esperado:** ✅ Todas aparecen en historial

### Test 7: Responsivo Mobile
1. Abrir en Chrome DevTools, modo mobile
2. Comprobar:
   - Formulario se ve bien en pantalla pequeña
   - Botones son clickeables
   - Resumen se adapta
   - Factura es legible

**Resultado esperado:** ✅ Todo visible y funcional

---

## Solucionar Problemas

### Problema: "El carrito está vacío" en checkout
**Causa:** No hay items en sessionStorage  
**Solución:** Agregar productos en tienda.php primero

### Problema: "Error de validación" sin razón
**Causa:** Email no válido o campo vacío  
**Solución:** Revisar que email tenga formato correcto (ej@ej.com)

### Problema: Confirmación no carga
**Causa:** No se creó el pedido en BD  
**Solución:** Revisar error en procesar_compra.php (F12 → Network)

### Problema: Factura se ve rota
**Causa:** CSS no carga correctamente  
**Solución:** Verificar ruta del CSS en header.php

### Problema: "Mis Pedidos" no muestra nada
**Causa:** No estás logueado o no tienes pedidos  
**Solución:** Logueate primero y haz una compra

### Problema: Método de pago no se guarda
**Causa:** Validación de whitelist fallida  
**Solución:** Usar solo: 'transferencia', 'wallet_qr', 'debito', 'efectivo'

---

## Tips Útiles

💡 **Para Testing Rápido:**
```
Usuario: testuser
Contraseña: password123
```

💡 **Ver JS Console (F12):**
Aquí verás si hay errores de JavaScript en carrito.js

💡 **Ver Network (F12 → Network):**
Aquí ves las llamadas AJAX a procesar_compra.php y sus respuestas

💡 **Limpiar localStorage:**
```javascript
// En consola:
localStorage.removeItem('carrito')
```

💡 **Ver carrito en localStorage:**
```javascript
// En consola:
console.log(JSON.parse(localStorage.getItem('carrito')))
```

---

## Próximos Pasos (Fase 3)

- 📧 Emails de confirmación automáticos
- 📄 PDF descargable de factura
- 🎡 Home con carousel de destacados
- 📊 Dashboard admin con estadísticas
- 🚚 Seguimiento de pedidos en tiempo real

---

**¡Listo para empezar! 🚀**

Para más ayuda, revisa:
- `FASE_2_CHECKOUT.md` - Detalles técnicos
- `RESUMEN_FASE_2.md` - Visión general del proyecto
- `PROXIMA_FASE_3.md` - Próximas características
