# ✅ CHECKLIST DE VERIFICACIÓN - FASE 2

## Pre-Verificación (Requisitos)

- [ ] XAMPP corriendo (Apache + MySQL)
- [ ] BD `bike_store` accesible
- [ ] Tabla `orders` existe con columnas actualizadas
- [ ] Tabla `order_items` existe
- [ ] `update_db.sql` ejecutado en BD

---

## Verificación de Archivos Creados

- [ ] `checkout.php` existe (250+ líneas)
- [ ] `confirmacion.php` existe (200+ líneas)
- [ ] `factura.php` existe (180+ líneas)
- [ ] `pedidos.php` existe (150+ líneas)
- [ ] `api/procesar_compra.php` existe (120+ líneas)
- [ ] `config/constants.php` existe (15+ líneas)
- [ ] Carpeta `api/` existe

---

## Verificación de Archivos Modificados

- [ ] `includes/header.php` tiene link "Mis Pedidos"
- [ ] `includes/header.php` tiene carrito icon con badge
- [ ] `carrito.php` existe (Fase 1)
- [ ] `tienda.php` existe (Fase 1)
- [ ] `assets/js/carrito.js` existe (Fase 1)
- [ ] `assets/css/tienda.css` existe (Fase 1)

---

## Verificación Técnica - Base de Datos

### Test: Conectar a BD
```sql
-- En terminal MySQL:
USE bike_store;
DESCRIBE orders;

-- Verificar columnas nuevas:
-- ✓ metodo_pago VARCHAR(50)
```

Resultado: [ ] PASS / [ ] FAIL

### Test: Estructura de Tablas
```sql
SELECT COUNT(*) FROM orders;
SELECT COUNT(*) FROM order_items;
SELECT COUNT(*) FROM productos;
```

Resultado: [ ] PASS / [ ] FAIL

---

## Verificación Funcional - Tienda

### Test 1: Acceder a Tienda
**URL:** `http://localhost/bike_storev1/tienda.php`

Verificar:
- [ ] Página carga sin errores
- [ ] Se muestran productos en tarjetas
- [ ] Selector de categoría funciona
- [ ] Botones "Agregar al Carrito" visibles

**Resultado:** [ ] PASS / [ ] FAIL

### Test 2: Agregar Producto al Carrito
**Acción:** Click en "Agregar al Carrito"

Verificar:
- [ ] Aparece toast de confirmación
- [ ] Contador en navbar se actualiza
- [ ] localStorage tiene carrito guardado (F12 → Application → localStorage)

**Resultado:** [ ] PASS / [ ] FAIL

### Test 3: Ver Carrito
**URL:** `http://localhost/bike_storev1/carrito.php`

Verificar:
- [ ] Se muestran los productos agregados
- [ ] Tabla tiene columnas: Producto, Precio, Cantidad, Subtotal
- [ ] Totales son correctos (suma de subtotales)
- [ ] Botón "Proceder al Checkout" visible

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación Funcional - Checkout

### Test 4: Cargar Checkout
**URL:** `http://localhost/bike_storev1/checkout.php` (con carrito lleno)

Verificar:
- [ ] Página carga sin errores
- [ ] Formulario visible con campos:
  - [ ] Nombre Completo
  - [ ] Email
  - [ ] Teléfono
  - [ ] Dirección
- [ ] 4 métodos de pago visibles:
  - [ ] Transferencia Bancaria
  - [ ] Carteras Electrónicas (QR)
  - [ ] Débito Automático
  - [ ] Efectivo (seleccionado por defecto)
- [ ] Panel de resumen en lado derecho
- [ ] Resumen muestra items del carrito

**Resultado:** [ ] PASS / [ ] FAIL

### Test 5: Validación del Formulario (Lado Cliente)
**Acción:** Click en "Confirmar Compra" sin llenar nada

Verificar:
- [ ] Formulario muestra errores en rojo
- [ ] Campos requeridos marcados con *
- [ ] No se envía (no hace llamada AJAX)

**Resultado:** [ ] PASS / [ ] FAIL

### Test 6: Llenar Formulario Correctamente
**Acción:** Llenar todos los campos:
- Nombre: "Juan Pérez"
- Email: "juan@example.com"
- Teléfono: "+58 2123456789"
- Dirección: "Calle Principal 123"
- Método: "Efectivo" (defecto)
- Check: Términos y condiciones

Verificar:
- [ ] Todos los campos aceptan entrada
- [ ] No hay errores de validación

**Resultado:** [ ] PASS / [ ] FAIL

### Test 7: Cambiar Método de Pago
**Acción:** Click en cada método de pago

Verificar:
- [ ] Card se resalta (border azul)
- [ ] Radio button se selecciona
- [ ] Texto informativo cambia debajo
- [ ] Se guarda en formulario

**Resultado:** [ ] PASS / [ ] FAIL

### Test 8: Procesar Compra (AJAX)
**Acción:** Click en "Confirmar Compra" con datos válidos

Verificar:
- [ ] Botón muestra spinner de carga
- [ ] Botón se deshabilita
- [ ] Página NO recarga (AJAX)
- [ ] Se envía POST a api/procesar_compra.php
- [ ] En F12 → Network, se ve respuesta JSON exitosa

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación Funcional - Confirmación

### Test 9: Cargar Página de Confirmación
**URL:** `http://localhost/bike_storev1/confirmacion.php?order_id=1` (tras compra exitosa)

Verificar:
- [ ] Página carga sin errores
- [ ] Banner verde "¡Pedido Confirmado!" visible
- [ ] Número de pedido #XXXXXX mostrado
- [ ] Información del cliente correcta:
  - [ ] Nombre
  - [ ] Email
  - [ ] Teléfono
  - [ ] Dirección
- [ ] Tabla de productos con:
  - [ ] Nombre del producto
  - [ ] Cantidad
  - [ ] Precio unitario
  - [ ] Subtotal
- [ ] Totales correctos (suma = total)
- [ ] Método de pago mostrado

**Resultado:** [ ] PASS / [ ] FAIL

### Test 10: Botones en Confirmación
**Acción:** Verificar cada botón

Verificar:
- [ ] "Seguir Comprando" → Redirige a tienda.php
- [ ] "Ver Factura" → Abre factura.php con order_id correcto
- [ ] "Ver Mis Pedidos" (si logueado) → Va a pedidos.php
- [ ] "Registra una Cuenta" (si no logueado) → Va a login.php

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación Funcional - Factura

### Test 11: Cargar Factura
**URL:** `http://localhost/bike_storev1/factura.php?order_id=1`

Verificar:
- [ ] Página carga sin errores
- [ ] Encabezado con logo/nombre empresa
- [ ] Número de factura #XXXXXX
- [ ] Información cliente correcta
- [ ] Dirección de envío mostrada
- [ ] Método de pago mostrado
- [ ] Tabla de productos con:
  - [ ] Descripción
  - [ ] Cantidad
  - [ ] Valor unitario
  - [ ] Total línea
- [ ] Subtotal correcto
- [ ] Envío: Gratis
- [ ] Total final correcto

**Resultado:** [ ] PASS / [ ] FAIL

### Test 12: Imprimir Factura
**Acción:** Ctrl+P o click en "Imprimir Factura"

Verificar:
- [ ] Diálogo de impresión se abre
- [ ] Botones "Imprimir" desaparecen en vista previa
- [ ] Layout se mantiene bien
- [ ] Se puede guardar como PDF

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación Funcional - Historial de Pedidos

### Test 13: Ver Mis Pedidos (Logueado)
**Prerequisito:** Estar logueado con usuario (no admin)  
**URL:** `http://localhost/bike_storev1/pedidos.php`

Verificar:
- [ ] Página carga sin errores
- [ ] Se muestran tarjetas de pedidos anteriores
- [ ] Cada tarjeta tiene:
  - [ ] Número de pedido
  - [ ] Fecha
  - [ ] Estado (badge con color)
  - [ ] Método de pago
  - [ ] Dirección
  - [ ] Total
  - [ ] Link "Ver Detalles"
- [ ] Click en "Ver Detalles" → confirmacion.php?order_id=X

**Resultado:** [ ] PASS / [ ] FAIL

### Test 14: Sin Pedidos
**Acción:** Loguearse con usuario nuevo que no tiene pedidos

Verificar:
- [ ] Mensaje: "No tienes pedidos aún"
- [ ] Botón "Ir a la Tienda" visible

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación de BD

### Test 15: Verificar Datos en BD
**Acción:** Ejecutar queries en MySQL

```sql
-- Verificar que se creó la orden
SELECT * FROM orders WHERE id = (SELECT MAX(id) FROM orders);

-- Verificar items de la última orden
SELECT * FROM order_items WHERE order_id = (SELECT MAX(id) FROM orders);

-- Verificar método de pago guardado
SELECT id, metodo_pago, total FROM orders ORDER BY id DESC LIMIT 1;
```

Verificar:
- [ ] Orden creada correctamente
- [ ] Items insertados correctamente
- [ ] Método de pago guardado
- [ ] Total correcto
- [ ] fecha_creacion actualizada

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación de Limpieza

### Test 16: localStorage Se Limpia
**Acción:** 
1. Abrir DevTools (F12)
2. Application → localStorage
3. Hacer compra completa
4. Verificar después de confirmación

Verificar:
- [ ] localStorage['carrito'] vacío después de confirmación
- [ ] Contador en navbar vuelve a 0

**Resultado:** [ ] PASS / [ ] FAIL

### Test 17: Sesión Se Limpia
**Acción:** Después de hacer compra

Verificar:
- [ ] $_SESSION['carrito'] no existe
- [ ] Ir a carrito.php → carrito vacío

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación Responsiva

### Test 18: Mobile (320px - 768px)
**Acción:** DevTools → Device Mode → iPhone/Android

Verificar en TODAS las páginas:
- [ ] Checkout.php se ve bien
- [ ] Formulario legible y clickeable
- [ ] Resumen se adapta
- [ ] Botones accesibles
- [ ] Métodos de pago en columna única

**Resultado:** [ ] PASS / [ ] FAIL

### Test 19: Tablet (768px - 1024px)
**Acción:** DevTools → Tablet mode

Verificar:
- [ ] Dos columnas (form + resumen) funciona
- [ ] Texto legible
- [ ] Interactivo

**Resultado:** [ ] PASS / [ ] FAIL

### Test 20: Desktop (1024px+)
**Acción:** Full screen en monitor

Verificar:
- [ ] Layout completo (2 columnas)
- [ ] Resumen sticky funciona
- [ ] Scroll suave

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación de Seguridad

### Test 21: SQL Injection
**Acción:** En campo Email, escribir: `' OR '1'='1`

Verificar:
- [ ] NO se ejecuta SQL inyectado
- [ ] Se valida email correctamente
- [ ] Error: "Email no es válido"

**Resultado:** [ ] PASS / [ ] FAIL

### Test 22: XSS Prevention
**Acción:** En campo Nombre, escribir: `<script>alert('XSS')</script>`

Verificar:
- [ ] En confirmación, NO ejecuta script
- [ ] Muestra el texto literal en HTML escapado

**Resultado:** [ ] PASS / [ ] FAIL

### Test 23: Email Validation
**Acción:** Intentar emails inválidos:
- "notanemail"
- "missing@domain"
- "@example.com"

Verificar:
- [ ] Todos son rechazados
- [ ] Error: "Email no es válido"

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación de Errores

### Test 24: Carrito Vacío en Checkout
**Acción:** Limpiar localStorage y acceder a checkout.php

Verificar:
- [ ] Redirige a carrito.php
- [ ] Mensaje: "Carrito vacío"

**Resultado:** [ ] PASS / [ ] FAIL

### Test 25: Order ID Inválido
**Acción:** 
- Acceder a `confirmacion.php?order_id=999999`
- Acceder a `factura.php?order_id=999999`

Verificar:
- [ ] Redirige a tienda.php
- [ ] NO muestra error en pantalla

**Resultado:** [ ] PASS / [ ] FAIL

### Test 26: Sin Permiso
**Acción:** Usuario normal intenta acceder:
- `usuarios/listar.php`

Verificar:
- [ ] Se niega acceso o redirige a index.php

**Resultado:** [ ] PASS / [ ] FAIL

---

## Verificación de Performance

### Test 27: Tiempo de Carga
**Acción:** Abrir DevTools → Network, recargar cada página

Verificar (en segundos):
- [ ] tienda.php: < 2s
- [ ] carrito.php: < 1s
- [ ] checkout.php: < 1.5s
- [ ] confirmacion.php: < 1s

**Resultado:** [ ] PASS / [ ] FAIL

### Test 28: API Response Time
**Acción:** En DevTools → Network, observar POST a procesar_compra.php

Verificar:
- [ ] Response time: < 1000ms
- [ ] Status: 200 OK
- [ ] Response type: application/json

**Resultado:** [ ] PASS / [ ] FAIL

---

## Resumen Final

### Puntuación Total

```
Total Tests: 28
Tests PASS: [ ] / 28

Porcentaje: _____ %

Requerido para Producción: 100% (28/28)
```

### Reporte de Problemas Encontrados

```
Problema 1:
-----------
Descripción: [describir]
Severidad: CRÍTICA / ALTA / MEDIA / BAJA
Estado: ABIERTO / EN PROGRESO / CERRADO

Problema 2:
-----------
[...]
```

---

## Firma de Aprobación

**Revisado por:** _________________  
**Fecha:** _________________  
**Estado:** [ ] APROBADO / [ ] REPROBADO  
**Observaciones:** _________________

---

**Próximo paso tras aprobación:** Iniciar FASE 3

✨ **¡Listo para producción!** ✨
