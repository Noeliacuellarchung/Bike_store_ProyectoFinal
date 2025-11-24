# 🔗 ÍNDICE DE URLs - BIKE STORE FASE 2

## Base
```
http://localhost/bike_storev1
```

---

## 🏪 Páginas Públicas (Sin Login Requerido)

### Home / Dashboard Público
- **http://localhost/bike_storev1/** - Home (dual: si login → dashboard, si no → login form)
- **http://localhost/bike_storev1/index.php** - Igual que arriba

### Tienda & Compra
- **http://localhost/bike_storev1/tienda.php** - Storefront con productos por categoría
- **http://localhost/bike_storev1/carrito.php** - Carrito de compras
- **http://localhost/bike_storev1/checkout.php** - Página de checkout
- **http://localhost/bike_storev1/confirmacion.php?order_id=1** - Confirmación de compra
- **http://localhost/bike_storev1/factura.php?order_id=1** - Factura imprimible

### Autenticación
- **http://localhost/bike_storev1/login.php** - Formulario de login
- **http://localhost/bike_storev1/logout.php** - Cerrar sesión

---

## 👤 Páginas de Usuario (Login Requerido)

### Mi Cuenta
- **http://localhost/bike_storev1/pedidos.php** - Historial de mis pedidos
- **http://localhost/bike_storev1/usuarios/editar.php?user_id=1** - Editar mi perfil

---

## 🔐 Páginas Administrativas (Solo Admin)

### Gestión de Productos
- **http://localhost/bike_storev1/productos/listar.php** - Listado de productos
- **http://localhost/bike_storev1/productos/crear.php** - Crear nuevo producto
- **http://localhost/bike_storev1/productos/editar.php?id=1** - Editar producto ID 1
- **http://localhost/bike_storev1/productos/eliminar.php?id=1** - Eliminar producto ID 1

### Gestión de Categorías
- **http://localhost/bike_storev1/categorias/listar.php** - Listado de categorías
- **http://localhost/bike_storev1/categorias/crear.php** - Crear categoría
- **http://localhost/bike_storev1/categorias/editar.php?id=1** - Editar categoría ID 1
- **http://localhost/bike_storev1/categorias/eliminar.php?id=1** - Eliminar categoría ID 1

### Gestión de Órdenes
- **http://localhost/bike_storev1/orders/listar.php** - Listado de todas las órdenes
- **http://localhost/bike_storev1/orders/crear.php** - Crear orden manual
- **http://localhost/bike_storev1/orders/editar.php?id=1** - Editar orden ID 1
- **http://localhost/bike_storev1/orders/anular.php?id=1** - Anular orden ID 1

### Gestión de Items de Órdenes
- **http://localhost/bike_storev1/order_items/listar_item.php** - Listado de items de órdenes
- **http://localhost/bike_storev1/order_items/crear_item.php** - Crear item
- **http://localhost/bike_storev1/order_items/editar_item.php?id=1** - Editar item ID 1
- **http://localhost/bike_storev1/order_items/eliminar_item.php?id=1** - Eliminar item ID 1

### Gestión de Usuarios
- **http://localhost/bike_storev1/usuarios/listar.php** - Listado de usuarios
- **http://localhost/bike_storev1/usuarios/crear.php** - Crear usuario
- **http://localhost/bike_storev1/usuarios/editar.php?user_id=1** - Editar usuario ID 1
- **http://localhost/bike_storev1/usuarios/eliminar.php?user_id=1** - Eliminar usuario ID 1

---

## 🔌 APIs (Backend)

### Procesar Compra
- **POST http://localhost/bike_storev1/api/procesar_compra.php**
  - Parámetros: cliente_nombre, cliente_email, cliente_telefono, cliente_direccion, metodo_pago
  - Response: JSON { success: true, order_id, redirect } o { error, detalles }

---

## 📄 Documentación

- **RESUMEN_FASE_2.md** - Resumen visual y técnico de Fase 2
- **FASE_2_CHECKOUT.md** - Documentación técnica detallada
- **GUIA_USO_FASE_2.md** - Guía de usuario paso a paso
- **PROXIMA_FASE_3.md** - Plan para Fase 3
- **README.md** (Este archivo)

---

## 🛠️ Configuración

- **config/db.php** - Conexión a BD MySQL
- **config/constants.php** - Constantes de la tienda
- **includes/header.php** - Header/Navbar centralizado
- **includes/footer.php** - Footer centralizado

---

## 📊 Estructura de Carpetas

```
bike_storev1/
├── api/
│   └── procesar_compra.php          [POST] Procesar compra
├── assets/
│   ├── css/
│   │   ├── main.css                 (antiguo)
│   │   └── tienda.css               [NEW] Estilos tienda + carrito
│   ├── images/
│   │   └── images.jfif
│   └── js/
│       ├── main.js                  (antiguo)
│       ├── carrito.js               [NEW] Gestión carrito localStorage
│       └── tienda.js                (pendiente)
├── config/
│   ├── db.php                       BD connection
│   └── constants.php                [NEW] Config tienda
├── includes/
│   ├── header.php                   Navbar + header
│   └── footer.php                   Footer
├── categorias/
│   ├── crear.php
│   ├── editar.php
│   ├── eliminar.php
│   └── listar.php
├── orden_items/
│   ├── crear_item.php
│   ├── editar_item.php
│   ├── eliminar_item.php
│   └── listar_item.php
├── orders/
│   ├── anular.php
│   ├── crear.php
│   ├── editar.php
│   └── listar.php
├── productos/
│   ├── crear.php
│   ├── editar.php
│   ├── eliminar.php
│   └── listar.php
├── uploads/
│   └── images.jfif
├── usuarios/
│   ├── crear.php
│   ├── editar.php
│   ├── eliminar.php
│   └── listar.php
├── autentication.php                Login handler
├── carrito.php                      [NEW] Carrito page
├── checkout.php                     [NEW] Checkout form
├── confirmacion.php                 [NEW] Order confirmation
├── create_test_user.php
├── factura.php                      [NEW] Factura imprimible
├── index.php                        Home/Dashboard
├── login.php                        Login form
├── logout.php                       Logout handler
├── pedidos.php                      [NEW] User orders history
├── tienda.php                       [NEW] Storefront
├── FASE_2_CHECKOUT.md               [NEW] Docs
├── GUIA_USO_FASE_2.md               [NEW] Docs
├── PROXIMA_FASE_3.md                [NEW] Docs
├── RESUMEN_FASE_2.md                [NEW] Docs
├── update_db.sql                    DB schema updates
└── README.md                        Este archivo
```

---

## 📱 Flujo de URLs por Usuario

### Cliente Nuevo (Sin Compra)
1. `tienda.php` - Ver productos
2. `carrito.php` - Ver carrito
3. `checkout.php` - Llenar datos
4. `api/procesar_compra.php` - API call
5. `confirmacion.php?order_id=X` - Ver confirmación
6. `factura.php?order_id=X` - Imprimir factura

### Cliente Logueado (Con Compras Previas)
1. `index.php` - Home dashboard
2. `pedidos.php` - Ver mis compras
3. `confirmacion.php?order_id=X` - Ver detalles pedido
4. `factura.php?order_id=X` - Ver factura anterior

### Administrador
1. `index.php` - Dashboard admin
2. `productos/listar.php` - Gestionar productos
3. `categorias/listar.php` - Gestionar categorías
4. `orders/listar.php` - Ver todas las órdenes
5. `usuarios/listar.php` - Gestionar usuarios

---

## 🧪 URLs para Pruebas

### Login Rápido
```
http://localhost/bike_storev1/login.php
Usuario: testuser
Contraseña: password123
```

### Test Tienda Completo
```
1. http://localhost/bike_storev1/tienda.php
   → Agregar 3 productos
   
2. http://localhost/bike_storev1/carrito.php
   → Cambiar cantidad, ver total
   
3. http://localhost/bike_storev1/checkout.php
   → Llenar datos, seleccionar "Efectivo"
   
4. Confirmar compra
   → Se redirige a confirmacion.php?order_id=X
   
5. http://localhost/bike_storev1/factura.php?order_id=X
   → Imprimir con Ctrl+P
```

### Test Métodos de Pago
```
http://localhost/bike_storev1/checkout.php
- Click en cada método de pago
- Verificar que cambia el texto informativo
- Procesar con cada uno
- Revisar en BD que se guardó el método
```

### Test Admin
```
http://localhost/bike_storev1/login.php
Usuario: admin
Contraseña: [según tu instalación]

http://localhost/bike_storev1/orders/listar.php
→ Ver todos los pedidos
```

---

## 🔒 Acceso Restringido

| URL | Sin Login | Con Login User | Con Login Admin |
|-----|-----------|---|---|
| index.php | ✅ Login form | ✅ Dashboard | ✅ Dashboard |
| tienda.php | ✅ Acceso | ✅ Acceso | ✅ Acceso |
| carrito.php | ✅ Acceso | ✅ Acceso | ✅ Acceso |
| checkout.php | ✅ Acceso* | ✅ Acceso* | ✅ Acceso* |
| pedidos.php | ❌ Redirect | ✅ Acceso | ✅ Acceso |
| productos/listar.php | ❌ Redirect | ✅ Acceso | ✅ Acceso |
| usuarios/listar.php | ❌ Redirect | ❌ Denied | ✅ Acceso |

*Acceso sin restricción, pero carrito vacío → redirige a carrito.php

---

## 🚀 Próximas URLs (Fase 3)

```
http://localhost/bike_storev1/           → Home con carousel (en desarrollo)
http://localhost/bike_storev1/dashboard.php → Admin dashboard (en desarrollo)
http://localhost/bike_storev1/api/generar_pdf.php → PDF generator (en desarrollo)
```

---

## 📧 Contacto API (Próxima)
```
POST api/send_email.php
- order_id
- recipient_email
- template: 'confirmation', 'shipped', 'delivered'
```

---

**Última actualización:** Fase 2 Completa  
**Revisión recomendada:** Antes de Fase 3
