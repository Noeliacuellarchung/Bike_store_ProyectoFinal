<?php
require_once(__DIR__ . '/../config/db.php');

// Evitar que warnings/notices rompan la respuesta JSON en producción
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();

header('Content-Type: application/json; charset=utf-8');

// Validar que sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit();
}

// Obtener datos del formulario
$cliente_nombre = $_POST['cliente_nombre'] ?? null;
$cliente_email = $_POST['cliente_email'] ?? null;
$cliente_telefono = $_POST['cliente_telefono'] ?? null;
$cliente_direccion = $_POST['cliente_direccion'] ?? null;
$metodo_pago = $_POST['metodo_pago'] ?? 'efectivo';
$carrito = $_SESSION['carrito'] ?? [];

// Validación de datos requeridos
$errores = [];

if (empty($cliente_nombre)) $errores[] = 'El nombre es requerido';
if (empty($cliente_email)) $errores[] = 'El email es requerido';
if (!filter_var($cliente_email, FILTER_VALIDATE_EMAIL)) $errores[] = 'El email no es válido';
if (empty($cliente_telefono)) $errores[] = 'El teléfono es requerido';
if (empty($cliente_direccion)) $errores[] = 'La dirección es requerida';
if (!in_array($metodo_pago, ['transferencia', 'wallet_qr', 'debito', 'efectivo'])) 
    $errores[] = 'Método de pago no válido';
if (empty($carrito)) $errores[] = 'El carrito está vacío';

// Si hay errores, retornar
if (!empty($errores)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Validación fallida', 'detalles' => $errores]);
    exit();
}

try {
    // Iniciar transacción
    $pdo->beginTransaction();

    // Buscar o crear cliente
    $stmt_find_customer = $pdo->prepare("SELECT customer_id FROM customers WHERE email = ?");
    $stmt_find_customer->execute([$cliente_email]);
    $customer = $stmt_find_customer->fetch(PDO::FETCH_ASSOC);

    $customer_id = null;
    if ($customer) {
        $customer_id = $customer['customer_id'];
    } else {
        // Cliente no existe, crearlo
        $nombre_parts = explode(' ', $cliente_nombre, 2);
        $first_name = $nombre_parts[0];
        $last_name = $nombre_parts[1] ?? '';

        $stmt_create_customer = $pdo->prepare(
            "INSERT INTO customers (first_name, last_name, email, phone, street) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt_create_customer->execute([$first_name, $last_name, $cliente_email, $cliente_telefono, $cliente_direccion]);
        $customer_id = $pdo->lastInsertId();
    }

    // Calcular total
    $total = 0;
    foreach ($carrito as $item) {
        $total += $item['price'] * $item['cantidad'];
    }

    // Obtener user_id si está logueado
    $user_id = $_SESSION['user_id'] ?? null;

    // Crear orden en la BD
    // Detectar qué columnas existen en la tabla `orders` y construir el INSERT dinámicamente
    $stmt = $pdo->query("DESCRIBE orders");
    $columns = [];
    while ($col = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $col['Field'];
    }

    // Usar el customer_id que buscamos o creamos
    $insertColumn = in_array('customer_id', $columns) ? 'customer_id' : null;
    $insertValue = $customer_id;

    // Si la columna existe pero el usuario no está logueado y la columna es NOT NULL,
    // usar 0 como valor por compatibilidad con esquemas que requieren customer_id
    if ($insertColumn && $insertValue === null) {
        try {
            $colStmt = $pdo->prepare("SHOW COLUMNS FROM orders WHERE Field = ?");
            $colStmt->execute([$insertColumn]);
            $colInfo = $colStmt->fetch(PDO::FETCH_ASSOC);
            if ($colInfo && isset($colInfo['Null']) && strtoupper($colInfo['Null']) === 'NO') {
                $insertValue = 0; // fallback para guest
            }
        } catch (Exception $e) {
            // Silenciar y dejar insertValue como estaba
        }
    }

    // Mapear posibles nombres de columnas para campos de cliente
    $candidates = [
        'nombre' => ['cliente_nombre', 'nombre', 'customer_name', 'full_name'],
        'email' => ['cliente_email', 'email', 'customer_email'],
        'telefono' => ['cliente_telefono', 'telefono', 'phone'],
        'direccion' => ['cliente_direccion', 'direccion', 'address']
    ];

    $found = [];
    foreach ($candidates as $key => $alts) {
        foreach ($alts as $alt) {
            if (in_array($alt, $columns)) {
                $found[$key] = $alt;
                break;
            }
        }
    }

    // Detectar columna para total si existe
    $totalCol = in_array('total', $columns) ? 'total' : (in_array('total_amount', $columns) ? 'total_amount' : null);

    // Construir lista de columnas a insertar (mantener orden coherente con valores)
    $insertCols = [];
    $placeholders = [];
    $values = [];

    if ($insertColumn) {
        $insertCols[] = $insertColumn;
        $placeholders[] = '?';
        $values[] = $insertValue;
    }

    // Agregar campos de cliente si existen
    if (!empty($found['nombre'])) { $insertCols[] = $found['nombre']; $placeholders[] = '?'; $values[] = $cliente_nombre; }
    if (!empty($found['email'])) { $insertCols[] = $found['email']; $placeholders[] = '?'; $values[] = $cliente_email; }
    if (!empty($found['telefono'])) { $insertCols[] = $found['telefono']; $placeholders[] = '?'; $values[] = $cliente_telefono; }
    if (!empty($found['direccion'])) { $insertCols[] = $found['direccion']; $placeholders[] = '?'; $values[] = $cliente_direccion; }

    // método de pago (si existe la columna)
    if (in_array('metodo_pago', $columns)) { $insertCols[] = 'metodo_pago'; $placeholders[] = '?'; $values[] = $metodo_pago; }

    // total
    if ($totalCol) { $insertCols[] = $totalCol; $placeholders[] = '?'; $values[] = $total; }

    // estado y fecha_creacion si existen
    if (in_array('estado', $columns)) { $insertCols[] = 'estado'; $placeholders[] = '?'; $values[] = 'pendiente'; }
    if (in_array('fecha_creacion', $columns) || in_array('created_at', $columns)) {
        // Si la columna existe, pasamos NOW() desde SQL en vez de bindear un valor
        // Para ello añadimos la columna y una marca especial para la placeholder
        $dateCol = in_array('fecha_creacion', $columns) ? 'fecha_creacion' : 'created_at';
        $insertCols[] = $dateCol;
        $placeholders[] = 'NOW()';
        // No añadimos valor en $values para NOW()
    }

    if (empty($insertCols)) {
        throw new Exception('No se encontraron columnas válidas para insertar el pedido en la tabla orders');
    }

    // Construir la cláusula VALUES respetando placeholders 'NOW()' que no deben llevar ?
    $valuesToBind = $values; // copia de valores que sí deben bindearse
    $valuesPlaceholders = [];
    foreach ($placeholders as $ph) {
        if ($ph === 'NOW()') {
            $valuesPlaceholders[] = 'NOW()';
        } else {
            $valuesPlaceholders[] = '?';
        }
    }

    $sql = "INSERT INTO orders (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $valuesPlaceholders) . ")";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($valuesToBind);

    // Obtener ID del pedido creado
    $order_id = $pdo->lastInsertId();

    // Insertar items del pedido
    // Detectar columnas existentes en order_items y mapear nombres (soporte product_id/producto_id, quantity/cantidad, price/precio)
    $stmtCols = $pdo->query("DESCRIBE order_items");
    $itemCols = [];
    while ($c = $stmtCols->fetch(PDO::FETCH_ASSOC)) {
        $itemCols[] = $c['Field'];
    }

    // Mapear nombres
    $col_product = in_array('product_id', $itemCols) ? 'product_id' : (in_array('producto_id', $itemCols) ? 'producto_id' : null);
    $col_quantity = in_array('quantity', $itemCols) ? 'quantity' : (in_array('cantidad', $itemCols) ? 'cantidad' : null);
    $col_price = in_array('price', $itemCols) ? 'price' : (in_array('precio', $itemCols) ? 'precio' : null);
    $col_order = in_array('order_id', $itemCols) ? 'order_id' : (in_array('pedido_id', $itemCols) ? 'pedido_id' : null);
    $col_discount = in_array('discount', $itemCols) ? 'discount' : null;


    if (!$col_order || !$col_product || !$col_quantity || !$col_price) {
        throw new Exception('Estructura de table order_items no soportada. Columnas esperadas no encontradas.');
    }

    $insertColsItems = [$col_order, $col_product, $col_quantity, $col_price];
    if ($col_discount) {
        $insertColsItems[] = $col_discount;
    }
    $placeholdersItems = array_fill(0, count($insertColsItems), '?');
    $sql_item = "INSERT INTO order_items (" . implode(', ', $insertColsItems) . ") VALUES (" . implode(', ', $placeholdersItems) . ")";
    $stmt_item = $pdo->prepare($sql_item);

    foreach ($carrito as $item) {
        $valuesItem = [
            $order_id,
            // algunos carritos usan 'id' o 'product_id'
            $item['id'] ?? ($item['product_id'] ?? null),
            $item['cantidad'] ?? ($item['quantity'] ?? 1),
            $item['price'] ?? ($item['precio'] ?? 0)
        ];

        if ($col_discount) {
            $valuesItem[] = $item['discount'] ?? 0;
        }

        // Validación rápida de valores
        if ($valuesItem[1] === null) {
            throw new Exception('Item sin identificador de producto (id/product_id)');
        }

        $stmt_item->execute($valuesItem);
    }

    // Commit de transacción
    $pdo->commit();

    // Limpiar sesión del carrito
    unset($_SESSION['carrito']);

    // Construir URL de redirect absoluto dentro del sitio para evitar resoluciones relativas
    // Intentar deducir el prefijo del sitio (por ejemplo '/bike_storev1')
    $siteRoot = '';
    if (!empty($_SERVER['HTTP_HOST']) && !empty($_SERVER['SCRIPT_NAME'])) {
        // Modo HTTP: '/bike_storev1/api/procesar_compra.php' -> dirname(dirname(...)) => '/bike_storev1'
        $siteRoot = dirname(dirname($_SERVER['SCRIPT_NAME']));
        if ($siteRoot === '/' || $siteRoot === '\\') $siteRoot = '';
    } else {
        // CLI or unknown environment: usar el nombre de la carpeta del proyecto como prefijo
        $projectFolder = basename(dirname(__DIR__));
        if (!empty($projectFolder)) {
            $siteRoot = '/' . $projectFolder;
        }
    }

    $redirectUrl = rtrim($siteRoot, '/') . '/confirmacion.php?order_id=' . $order_id;

    // Retornar éxito con redirect absoluto (relativo al host)
    echo json_encode([
        'success' => true,
        'message' => 'Pedido creado exitosamente',
        'order_id' => $order_id,
        'redirect' => $redirectUrl
    ]);

} catch (Exception $e) {
    // Rollback
    $pdo->rollBack();
    
    http_response_code(500);
    // Log the error server-side for debugging
    error_log('procesar_compra error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error al procesar la compra',
        'detalles' => $e->getMessage()
    ]);
}
