<?php
require_once __DIR__ . '/../classes/EmailService.php';

// Construir pedido de prueba
$pedido = [
    'id' => 9999,
    'fecha_creacion' => date('Y-m-d H:i:s'),
    'cliente_nombre' => 'Usuario Prueba',
    'cliente_email' => 'test@example.com',
    'cliente_telefono' => '00000000',
    'cliente_direccion' => 'Calle Falsa 123',
    'total' => 123.45,
    'metodo_pago' => 'efectivo',
    'estado' => 'pendiente'
];

$items = [
    ['producto_nombre' => 'Bicicleta Test', 'cantidad' => 1, 'precio' => 123.45]
];

$result = enviar_email('confirmacion', ['pedido' => $pedido, 'items' => $items]);
var_dump($result);
