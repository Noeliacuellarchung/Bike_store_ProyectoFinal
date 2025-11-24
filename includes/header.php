<?php if (session_status() === PHP_SESSION_NONE) session_start(); ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bike Store</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Optional: Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Tienda CSS -->
    <link href="/bike_storev1/assets/css/tienda.css" rel="stylesheet">

    <!-- Placeholder for additional stylesheets -->
    <?php if (isset($extra_css)): ?>
        <?php foreach ($extra_css as $css_file): ?>
            <link href="<?= htmlspecialchars($css_file) ?>" rel="stylesheet">
        <?php endforeach; ?>
    <?php endif; ?>

    <style>
        .navbar-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .navbar-custom .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            transition: transform 0.3s;
        }
        .navbar-custom .navbar-brand:hover {
            transform: scale(1.05);
        }
        .navbar-custom .nav-link {
            font-weight: 500;
            transition: all 0.3s;
            position: relative;
            margin: 0 8px;
        }
        .navbar-custom .nav-link:hover {
            color: #ffd700 !important;
            transform: translateY(-2px);
        }
        .navbar-custom .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: -5px;
            left: 50%;
            background: #ffd700;
            transition: all 0.3s;
            transform: translateX(-50%);
        }
        .navbar-custom .nav-link:hover::after {
            width: 100%;
        }
        .user-dropdown {
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 8px 12px;
            transition: all 0.3s;
        }
        .user-dropdown:hover {
            background: rgba(255,255,255,0.2);
        }
    </style>

</head>
<body class="d-flex flex-column min-vh-100">

<?php if (!empty($_SESSION['username'] ?? null)): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="/bike_storev1/">
        <i class="bi bi-bicycle me-2"></i>
        <span>Bike Store</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="/bike_storev1/">
                <i class="bi bi-house me-1"></i>Inicio
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="/bike_storev1/tienda.php">
                <i class="bi bi-shop me-1"></i>Tienda
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="/bike_storev1/pedidos.php">
                <i class="bi bi-box-seam me-1"></i>Mis Pedidos
            </a>
        </li>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="adminMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-gear me-1"></i>Administración
            </a>
            <ul class="dropdown-menu" aria-labelledby="adminMenu">
                <li><a class="dropdown-item" href="/bike_storev1/productos/listar.php"><i class="bi bi-bicycle me-1"></i> Gestionar Productos</a></li>
                <li><a class="dropdown-item" href="/bike_storev1/tiendas/listar.php"><i class="bi bi-shop me-1"></i> Gestionar Tiendas</a></li>
                <li><a class="dropdown-item" href="/bike_storev1/categorias/listar.php"><i class="bi bi-tag me-1"></i> Gestionar Categorías</a></li>
                <li><a class="dropdown-item" href="/bike_storev1/usuarios/listar.php"><i class="bi bi-people me-1"></i> Gestionar Usuarios</a></li>
            </ul>
        </li>
      </ul>

      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <!-- Carrito -->
        <li class="nav-item">
            <a class="nav-link position-relative" href="/bike_storev1/carrito.php">
                <i class="bi bi-cart3"></i>
                <span id="carrito-contador" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display:none;">0</span>
            </a>
        </li>
        
        <?php if (!empty($_SESSION['username'] ?? null)): ?>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person-circle me-2"></i><?= htmlspecialchars($_SESSION['username']) ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                    <li><a class="dropdown-item" href="/bike_storev1/usuarios/editar.php?user_id=<?= $_SESSION['user_id'] ?? '' ?>">
                        <i class="bi bi-person me-2"></i>Mi perfil
                    </a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="/bike_storev1/logout.php?logout=true">
                        <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
                    </a></li>
                </ul>
            </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<?php else: ?>
<!-- Navbar para usuarios no logueados -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="/bike_storev1/">
        <i class="bi bi-bicycle me-2"></i>
        <span>Bike Store</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
            <a class="nav-link" href="/bike_storev1/tienda.php">
                <i class="bi bi-shop me-1"></i>Tienda
            </a>
        </li>
      </ul>

      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <!-- Carrito -->
        <li class="nav-item me-3">
            <a class="nav-link position-relative" href="/bike_storev1/carrito.php">
                <i class="bi bi-cart3"></i>
                <span id="carrito-contador" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="display:none;">0</span>
            </a>
        </li>
        
        <!-- Login -->
        <li class="nav-item">
            <a class="nav-link" href="/bike_storev1/login.php">
                <i class="bi bi-box-arrow-in-right me-1"></i>Iniciar Sesión
            </a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<?php endif; ?>

<!-- Sincronizar carrito del navegador con la sesión del servidor si es necesario -->
<?php $serverHasCart = !empty($_SESSION['carrito'] ?? []); ?>
<script>
    (function(){
        var serverHasCart = <?= $serverHasCart ? 'true' : 'false' ?>;
        try {
            if (!serverHasCart && window.localStorage) {
                var stored = localStorage.getItem('carrito');
                if (stored) {
                    // Enviar al servidor (no bloquear render)
                    fetch('/bike_storev1/api/sync_cart.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: stored
                    }).then(function(res){
                        return res.json().catch(function(){return null});
                    }).then(function(data){
                        // Si sincronizó, actualizar contador visual
                        try {
                            var contador = document.getElementById('carrito-contador');
                            var cart = JSON.parse(stored);
                            var total = Object.values(cart).reduce(function(acc, it){ return acc + (parseInt(it.cantidad)||0); }, 0);
                            if (contador) {
                                if (total > 0) {
                                    contador.textContent = total;
                                    contador.style.display = 'inline-block';
                                } else {
                                    contador.style.display = 'none';
                                }
                            }
                        } catch(e) { /* ignore */ }
                    }).catch(function(err){
                        // no crítico
                        console.warn('sync_cart header failed', err);
                    });
                }
            }
        } catch(e) { console.warn('header sync error', e); }
    })();
</script>

<main class="container py-4">
