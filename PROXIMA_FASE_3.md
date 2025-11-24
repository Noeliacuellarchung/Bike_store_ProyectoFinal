# 🚀 FASE 3 - HOME CON CAROUSEL + FACTURACIÓN

## Descripción General

La Fase 3 se enfocará en mejorar la experiencia del usuario en la página principal y completar el sistema de facturación.

## 📋 Tareas Pendientes

### Parte A: Home Mejorado

#### 1. Crear Carousel de Destacados
- [ ] Crear sección hero con carousel (Swiper.js)
- [ ] Mostrar 5 productos destacados (campo `destacado = 1`)
- [ ] Navegación con flechas y dots
- [ ] Autoplay cada 5 segundos
- [ ] Responsivo (full-width en mobile, container en desktop)

#### 2. Crear Sección "Más Vendidos"
- [ ] Mostrar 4-6 productos más vendidos (`mas_vendidos = 1`)
- [ ] Grid responsivo (1 col mobile, 2 tablet, 4 desktop)
- [ ] Tarjetas con hover effects
- [ ] Link a carrito desde cada producto

#### 3. Crear Sección de Categorías
- [ ] Mostrar todas las categorías como cards
- [ ] Cada card muestra: nombre, cantidad de productos, imagen representativa
- [ ] Link a filtro de tienda por categoría

#### 4. Crear Sección de Testimonios (Opcional)
- [ ] Carousel con testimonios de clientes
- [ ] Estrellas de calificación
- [ ] Foto del cliente

### Parte B: Facturación Avanzada

#### 1. Mejorar factura.php
- [ ] Agregar QR code del pedido (phpqrcode o similar)
- [ ] Incluir número de serie de factura
- [ ] Mostrar código de rastreo/seguimiento
- [ ] Footer con términos de devolución

#### 2. Generar PDF Real (dompdf)
- [ ] Instalar composer + dompdf
- [ ] Crear generador_pdf.php
- [ ] Exportar factura como PDF descargable
- [ ] Guardar PDF en servidor

#### 3. Sistema de Email
- [ ] Instalar PHPMailer
- [ ] Crear mailer_config.php
- [ ] Enviar email con factura al confirmar compra
- [ ] Enviar confirmación de envío cuando estado cambie a "enviado"

### Parte C: Dashboard Admin (Inicio)

#### 1. Estadísticas de Ventas
- [ ] Total de ventas del mes
- [ ] Número de pedidos pendientes
- [ ] Producto más vendido
- [ ] Clientes nuevos este mes

#### 2. Gráficos (Chart.js)
- [ ] Gráfico de ventas por mes (last 12 months)
- [ ] Gráfico de distribución de métodos de pago
- [ ] Gráfico de categorías más compradas

#### 3. Tabla de Pedidos Recientes
- [ ] Últimos 5 pedidos
- [ ] Mostrar estado con badge
- [ ] Acciones rápidas: ver detalles, cambiar estado

## 🎨 Cambios en Interfaz

### Home (index.php) - Rediseño

```
┌─────────────────────────────────┐
│  HERO + CAROUSEL DESTACADOS    │
│   [← 5 Productos →]            │
└─────────────────────────────────┘

┌─────────────────────────────────┐
│  MÁS VENDIDOS                  │
│  [Card][Card][Card][Card]      │
└─────────────────────────────────┘

┌─────────────────────────────────┐
│  CATEGORÍAS                     │
│  [Cat1][Cat2][Cat3][Cat4]      │
└─────────────────────────────────┘

┌─────────────────────────────────┐
│  TESTIMONIOS (Opcional)        │
│   [← Testimonio →]             │
└─────────────────────────────────┘

┌─────────────────────────────────┐
│  CALL TO ACTION                │
│  "Comienza a comprar"          │
└─────────────────────────────────┘
```

## 📚 Librerías a Instalar

```bash
composer require dompdf/dompdf
composer require phpmailer/phpmailer
composer require qrcode/php
```

O via CDN:
```html
<!-- Swiper.js para carousel -->
<link href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<!-- Chart.js para gráficos -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
```

## 📁 Estructura de Archivos Nuevos

```
config/
├── constants.php ✅
├── mailer.php          [NEW]
└── pdf_config.php      [NEW]

assets/
├── js/
│   ├── carrito.js ✅
│   ├── carousel.js     [NEW]
│   └── charts.js       [NEW]
└── css/
    ├── tienda.css ✅
    └── home.css        [NEW]

api/
├── procesar_compra.php ✅
└── generar_pdf.php     [NEW]

pages/
└── [Future: separar pages en carpeta]

index.php [UPDATED - Dashboard dual]
```

## 🔄 Cambios en BD

### Nuevas Columnas (ya agregadas en update_db.sql)
- `destacado` TINYINT DEFAULT 0
- `mas_vendidos` TINYINT DEFAULT 0
- Actualizar productos existentes con estos flags

## ⚠️ Consideraciones

### Seguridad
- ✅ Validar que solo admin vea dashboard admin
- ✅ No exponer rutas de PDF generadas
- ✅ Encriptar datos sensibles en emails

### Performance
- ⚡ Caché de carousel images
- ⚡ Lazy loading de imágenes
- ⚡ Minificar CSS/JS

### SEO
- 📱 Meta tags en home
- 📱 Schema markup para productos
- 📱 Sitemap.xml

## 📋 Checklist de Validación

- [ ] Home carga sin errores
- [ ] Carousel funciona en todos los navegadores
- [ ] Responsivo en mobile/tablet/desktop
- [ ] PDF se genera correctamente
- [ ] Email se envía con factura
- [ ] Dashboard admin muestra estadísticas correctas
- [ ] Todos los gráficos son precisos
- [ ] Performance Lighthouse > 80

## 🎯 Orden Sugerido

1. Home + Carousel Destacados (Prioridad alta)
2. Más Vendidos section (Prioridad alta)
3. Mejorar factura.php (Prioridad media)
4. Generar PDF (Prioridad media)
5. Sistema de email (Prioridad media)
6. Dashboard admin (Prioridad media)
7. Gráficos admin (Prioridad baja)

---

**Estimado de tiempo**: 15-20 horas desarrollo
**Dificultad**: Media-Alta
**Dependencias**: Carousel + PDF + Email libraries

Luego de Fase 3, continuar con:
- Fase 4: Integraciones de Pago (Stripe, PayPal)
- Fase 5: Sistema de Búsqueda Avanzada
- Fase 6: Calificaciones y Reseñas
