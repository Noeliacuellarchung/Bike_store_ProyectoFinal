<?php
// Prueba CLI para ejecutar procesar_compra.php sin HTTP
require_once(__DIR__ . '/../config/db.php');
if (session_status() === PHP_SESSION_NONE) session_start();

// Simular POST
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'cliente_nombre' => 'CLI Cliente',
    'cliente_email' => 'cli@example.com',
    'cliente_telefono' => '99999999',
    'cliente_direccion' => 'Direccion CLI 1',
    'metodo_pago' => 'efectivo'
];

// Carrito de prueba (ajusta id si es necesario)
$_SESSION['carrito'] = [
    [
        'id' => 1,
        'nombre' => 'Producto CLI',
        'price' => 5.50,
        'cantidad' => 1,
    ]
];

// Capturar la salida
ob_start();
try {
    include __DIR__ . '/../api/procesar_compra.php';
} catch (Throwable $t) {
    $out = ob_get_clean();
    echo json_encode(['success' => false, 'error' => 'Exception', 'message' => $t->getMessage(), 'output' => $out], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit(1);
}

$out = ob_get_clean();
// Mostrar lo que imprimió el script (normalmente JSON)
echo $out . PHP_EOL;
