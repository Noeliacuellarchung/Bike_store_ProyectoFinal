<?php
require_once('config/db.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Obtener categorías
try {
    $categorias = $pdo->query("SELECT * FROM categorias ORDER BY descripcion ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categorias = [];
}

// Obtener categoría seleccionada
$categoria_id = isset($_GET['categoria']) ? (int)$_GET['categoria'] : null;

// Construir consulta de productos
$query = "SELECT * FROM productos WHERE 1=1";
$params = [];

if ($categoria_id) {
    $query .= " AND category_id = ?";
    $params[] = $categoria_id;
}

$query .= " ORDER BY product_name ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $productos = [];
}

// Obtener la categoría actual
$cat_actual = null;
if ($categoria_id && $categorias) {
    foreach ($categorias as $cat) {
        if ($cat['category_id'] == $categoria_id) {
            $cat_actual = $cat;
            break;
        }
    }
}
?>

<?php include_once('includes/header.php'); ?>

<div class="container-fluid py-4">
    <div class="container">
        <!-- Título de sección -->
        <div class="mb-5">
            <h1 class="display-6 fw-bold">
                <?php if ($cat_actual): ?>
                    <?= htmlspecialchars($cat_actual['descripcion']) ?>
                <?php else: ?>
                    Todos los Productos
                <?php endif; ?>
            </h1>
            <p class="text-muted">Explora nuestro catálogo de bicicletas y accesorios de calidad</p>
        </div>

        <!-- Filtro de categorías (Horizontal) -->
        <div class="mb-5">
            <div class="d-flex gap-2 flex-wrap">
                <a href="tienda.php" class="btn <?= $categoria_id === null ? 'btn-primary' : 'btn-outline-primary' ?>">
                    Todos
                </a>
                <?php foreach ($categorias as $cat): ?>
                    <a href="tienda.php?categoria=<?= $cat['category_id'] ?>" 
                       class="btn <?= $categoria_id == $cat['category_id'] ? 'btn-primary' : 'btn-outline-primary' ?>">
                        <?= htmlspecialchars($cat['descripcion']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Grid de Productos en Tarjetas -->
        <div class="row g-4">
            <?php if (count($productos) > 0): ?>
                <?php foreach ($productos as $prod): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <div class="card h-100 shadow-sm producto-card">
                            <!-- Imagen -->
                            <div class="position-relative overflow-hidden" style="height: 250px;">
                                <?php
                                    // Normalizar ruta de imagen: soportar rutas antiguas con '../uploads/' o rutas relativas
                                    $image_url = '';
                                    if (!empty($prod['image'])) {
                                        $raw = $prod['image'];
                                        // Si la ruta comienza con '../', reemplazar por la ruta pública del proyecto
                                        if (strpos($raw, '../') === 0) {
                                            $image_url = preg_replace('#^\.\./+#', '/bike_storev1/', $raw);
                                        } elseif (strpos($raw, 'uploads/') === 0) {
                                            $image_url = '/bike_storev1/' . ltrim($raw, '/');
                                        } else {
                                            $image_url = $raw;
                                        }
                                    }
                                ?>
                                <?php if (!empty($image_url)): ?>
                                    <img src="<?= $image_url ?>" alt="<?= htmlspecialchars($prod['product_name']) ?>" 
                                         class="card-img-top img-fluid h-100 w-100" style="object-fit: cover;">
                                <?php else: ?>
                                    <div class="bg-light h-100 w-100 d-flex align-items-center justify-content-center">
                                        <i class="bi bi-bicycle fs-1 text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Badge de Descuento -->
                                <?php if (!empty($prod['discount']) && $prod['discount'] > 0): ?>
                                    <span class="badge bg-danger position-absolute top-2 end-2">
                                        -<?= $prod['discount'] ?>%
                                    </span>
                                <?php endif; ?>

                                <!-- Badge de Destacado -->
                                <?php if (!empty($prod['destacado'])): ?>
                                    <span class="badge bg-success position-absolute top-2 start-2">
                                        <i class="bi bi-star-fill me-1"></i>Destacado
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Contenido -->
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title fw-bold"><?= htmlspecialchars($prod['product_name']) ?></h5>
                                
                                <?php if (!empty($prod['modelo'])): ?>
                                    <p class="small text-muted mb-2">Modelo: <strong><?= htmlspecialchars($prod['modelo']) ?></strong></p>
                                <?php endif; ?>

                                <!-- Precios -->
                                <div class="mb-3">
                                    <?php 
                                    $precio_original = $prod['price'];
                                    $discount = $prod['discount'] ?? 0;
                                    $precio_final = $precio_original - ($precio_original * $discount / 100);
                                    ?>
                                    
                                    <?php if ($discount > 0): ?>
                                        <p class="mb-1">
                                            <span class="text-muted text-decoration-line-through">Bs. <?= number_format($precio_original, 2) ?></span>
                                        </p>
                                        <h4 class="text-success fw-bold">Bs. <?= number_format($precio_final, 2) ?></h4>
                                    <?php else: ?>
                                        <h4 class="text-primary fw-bold">Bs. <?= number_format($precio_original, 2) ?></h4>
                                    <?php endif; ?>
                                </div>

                                <!-- Cantidad y Botón -->
                                <div class="mt-auto">
                                    <div class="input-group mb-3">
                                        <input type="number" class="form-control cantidad-input" value="1" min="1" max="999">
                                        <button type="button" class="btn btn-primary agregar-carrito" 
                                            data-product-id="<?= $prod['product_id'] ?>"
                                            data-product-name="<?= htmlspecialchars($prod['product_name']) ?>"
                                            data-product-price="<?= $precio_final ?>"
                                            data-product-image="<?= htmlspecialchars($image_url) ?>">
                                            <i class="bi bi-cart-plus me-1"></i>Carrito
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center py-5">
                        <i class="bi bi-inbox fs-1 mb-3 d-block"></i>
                        <p>No hay productos disponibles en esta categoría</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once('includes/footer.php'); ?>

<script src="/bike_storev1/assets/js/carrito.js"></script>
