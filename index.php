<?php
require_once('config/db.php');
require_once('config/constants.php');

if (session_status() === PHP_SESSION_NONE) session_start();

// Verificar si el usuario ya está logueado
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'];
    $username = $_SESSION['username'];
} else {
    $user_id = null;
    $role = null;
    $username = null;
}

// Si no está logueado, obtener productos destacados y más vendidos
if (!$user_id) {
    try {
        $stmtDestacados = $pdo->query("
            SELECT * FROM productos 
            WHERE destacado = 1 
            ORDER BY id DESC 
            LIMIT 5
        ");
        $destacados = $stmtDestacados->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $destacados = [];
    }

    try {
        $stmtMasVendidos = $pdo->query("
            SELECT * FROM productos 
            WHERE mas_vendidos = 1 
            ORDER BY id DESC 
            LIMIT 6
        ");
        $mas_vendidos = $stmtMasVendidos->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $mas_vendidos = [];
    }

    try {
        $stmtCategorias = $pdo->query("
            SELECT c.*, COUNT(p.id) as producto_count 
            FROM categorias c 
            LEFT JOIN productos p ON c.id = p.categoria_id 
            GROUP BY c.id 
            ORDER BY c.nombre ASC
        ");
        $categorias = $stmtCategorias->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $categorias = [];
    }
}

$extra_css = ['/bike_storev1/assets/css/home.css'];
?>

<?php include_once('includes/header.php'); ?>

<?php if ($user_id && $role === 'admin'): ?>
    <!-- DASHBOARD ADMIN -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12">
                    <div class="card border-0 shadow-sm bg-primary text-white">
                        <div class="card-body p-5">
                            <h1 class="display-5 fw-bold mb-2">Panel de Administración</h1>
                            <p class="fs-5 mb-0">Bienvenido, <?= htmlspecialchars($username) ?> 👋</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="productos/listar.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift">
                            <div class="card-body text-center">
                                <div class="fs-1 text-danger mb-3">
                                    <i class="bi bi-bicycle"></i>
                                </div>
                                <h6 class="card-title">Productos</h6>
                                <p class="text-muted small">Gestionar catálogo</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="categorias/listar.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift">
                            <div class="card-body text-center">
                                <div class="fs-1 text-info mb-3">
                                    <i class="bi bi-tags"></i>
                                </div>
                                <h6 class="card-title">Categorías</h6>
                                <p class="text-muted small">Organizar productos</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="orders/listar.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift">
                            <div class="card-body text-center">
                                <div class="fs-1 text-warning mb-3">
                                    <i class="bi bi-bag-check"></i>
                                </div>
                                <h6 class="card-title">Pedidos</h6>
                                <p class="text-muted small">Ver todas las órdenes</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="usuarios/listar.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift">
                            <div class="card-body text-center">
                                <div class="fs-1 text-success mb-3">
                                    <i class="bi bi-people"></i>
                                </div>
                                <h6 class="card-title">Usuarios</h6>
                                <p class="text-muted small">Administrar usuarios</p>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="customers/listar.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift">
                            <div class="card-body text-center">
                                <div class="fs-1 text-info mb-3">
                                    <i class="bi bi-person-lines-fill"></i>
                                </div>
                                <h6 class="card-title">Clientes</h6>
                                <p class="text-muted small">Gestionar clientes</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($user_id): ?>
    <!-- DASHBOARD USER LOGUEADO -->
    <div class="container-fluid py-5 bg-light">
        <div class="container">
            <div class="row mb-5">
                <div class="col-12">
                    <div class="card border-0 shadow-sm bg-success text-white">
                        <div class="card-body p-5">
                            <h1 class="display-5 fw-bold mb-2">¡Bienvenido, <?= htmlspecialchars($username) ?>!</h1>
                            <p class="fs-5 mb-0">¿Qué deseas hacer hoy? 🛍️</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-12 col-md-6 col-lg-3">
                    <a href="tienda.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift border-0">
                            <div class="card-body text-center py-5">
                                <div class="fs-1 text-primary mb-3">
                                    <i class="bi bi-shop"></i>
                                </div>
                                <h6 class="card-title fw-bold">Ir a Tienda</h6>
                                <p class="text-muted small">Explorar productos</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="carrito.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift border-0">
                            <div class="card-body text-center py-5">
                                <div class="fs-1 text-warning mb-3">
                                    <i class="bi bi-cart3"></i>
                                </div>
                                <h6 class="card-title fw-bold">Mi Carrito</h6>
                                <p class="text-muted small">Ver compras</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="pedidos.php" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift border-0">
                            <div class="card-body text-center py-5">
                                <div class="fs-1 text-info mb-3">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                                <h6 class="card-title fw-bold">Mis Pedidos</h6>
                                <p class="text-muted small">Historial</p>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <a href="usuarios/editar.php?user_id=<?= $user_id ?>" class="text-decoration-none">
                        <div class="card h-100 shadow-sm hover-lift border-0">
                            <div class="card-body text-center py-5">
                                <div class="fs-1 text-danger mb-3">
                                    <i class="bi bi-person-circle"></i>
                                </div>
                                <h6 class="card-title fw-bold">Mi Perfil</h6>
                                <p class="text-muted small">Editar datos</p>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- HOME PÚBLICO - SIN LOGIN -->
    <section class="hero-section">
        <div class="container">
            <h1 class="display-3 fw-bold">La Aventura te Espera</h1>
            <p class="lead fs-4">Encuentra la bicicleta perfecta para tu próximo viaje. Calidad y rendimiento en un solo lugar.</p>
            <a href="tienda.php" class="cta-button">Explorar Tienda <i class="bi bi-arrow-right-circle ms-2"></i></a>
        </div>
    </section>

    <!-- SECCIÓN CATEGORÍAS -->
    <?php if (!empty($categorias)): ?>
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">Explora por Categoría</h2>
            <div class="row g-4">
                <?php foreach ($categorias as $categoria): ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="tienda.php?categoria=<?= urlencode($categoria['id']) ?>" class="category-card-new">
                            <div class="category-icon-new">
                                <i class="bi bi-bicycle"></i>
                            </div>
                            <span class="fw-bold"><?= htmlspecialchars($categoria['nombre']) ?></span>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- SECCIÓN DESTACADOS -->
    <?php if (!empty($destacados)): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title">Novedades Destacadas</h2>
            <div id="destacadosCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php foreach (array_chunk($destacados, 3) as $i => $chunk): ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <div class="row g-4">
                            <?php foreach ($chunk as $producto): ?>
                            <div class="col-12 col-md-4">
                                <div class="product-card">
                                    <img src="<?= htmlspecialchars($producto['imagen'] ?: 'assets/images/placeholder.svg') ?>" class="card-img-top" alt="<?= htmlspecialchars($producto['nombre']) ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars($producto['nombre']) ?></h5>
                                        <p class="card-text text-muted"><?= htmlspecialchars($producto['modelo'] ?? '') ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fs-5 fw-bold text-primary">Bs. <?= number_format($producto['price'], 2) ?></span>
                                            <a href="tienda.php" class="btn btn-sm btn-outline-primary">Ver más</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#destacadosCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#destacadosCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- SECCIÓN MÁS VENDIDOS -->
    <?php if (!empty($mas_vendidos)): ?>
    <section class="py-5">
        <div class="container">
            <h2 class="section-title">Los Más Populares</h2>
            <div id="masVendidosCarousel" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    <?php foreach (array_chunk($mas_vendidos, 3) as $i => $chunk): ?>
                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                        <div class="row g-4">
                            <?php foreach ($chunk as $producto): ?>
                            <div class="col-12 col-md-4">
                                <div class="product-card">
                                    <img src="<?= htmlspecialchars($producto['imagen'] ?: 'assets/images/placeholder.svg') ?>" class="card-img-top" alt="<?= htmlspecialchars($producto['nombre']) ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?= htmlspecialchars($producto['nombre']) ?></h5>
                                        <p class="card-text text-muted"><?= htmlspecialchars($producto['modelo'] ?? '') ?></p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fs-5 fw-bold text-primary">Bs. <?= number_format($producto['price'], 2) ?></span>
                                            <a href="tienda.php" class="btn btn-sm btn-outline-primary">Ver más</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#masVendidosCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#masVendidosCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </section>
    <?php endif; ?>

<?php endif; ?>

<?php include_once('includes/footer.php'); ?>
