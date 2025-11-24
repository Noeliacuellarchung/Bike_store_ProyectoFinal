<?php
// Script de prueba para endpoints de carrito
// Uso: php scripts/test_cart_endpoints.php

$base = 'http://localhost/bike_storev1';

function postJson($url, $data) {
    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => json_encode($data),
            'timeout' => 10
        ]
    ];
    $context  = stream_context_create($opts);
    return @file_get_contents($url, false, $context);
}

function postForm($url, $data) {
    $content = http_build_query($data);
    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $content,
            'timeout' => 10
        ]
    ];
    $context  = stream_context_create($opts);
    return @file_get_contents($url, false, $context);
}

echo "Testing cart endpoints against $base\n\n";

$sampleCart = [
    '101' => ['id' => '101','nombre'=>'Montero','price'=>500.00,'image'=>'/bike_storev1/uploads/montero.jpg','cantidad'=>3],
    '102' => ['id' => '102','nombre'=>'Ryders','price'=>250.00,'image'=>'/bike_storev1/uploads/ryders.jpg','cantidad'=>3]
];

echo "1) Sync cart (POST /api/sync_cart.php)\n";
$res = postJson($base . '/api/sync_cart.php', $sampleCart);
echo "Response:\n" . ($res === false ? "(no response)" : $res) . "\n\n";

echo "2) Remove item id=101 (POST /api/remove_item.php)\n";
$res = postForm($base . '/api/remove_item.php', ['id' => '101']);
echo "Response:\n" . ($res === false ? "(no response)" : $res) . "\n\n";

echo "3) Clear cart (POST /api/clear_cart.php)\n";
$res = postForm($base . '/api/clear_cart.php', []);
echo "Response:\n" . ($res === false ? "(no response)" : $res) . "\n\n";

echo "4) Re-sync cart and check count\n";
$res = postJson($base . '/api/sync_cart.php', $sampleCart);
echo "Sync response:\n" . ($res === false ? "(no response)" : $res) . "\n\n";

echo "Done. If any response is empty or an HTTP error occurred, asegúrate de que Apache/XAMPP está corriendo y que la URL base es accesible.\n";
