<?php
// test_purchase.php deshabilitado: endpoint temporal removido por seguridad.
header('Content-Type: application/json; charset=utf-8');
http_response_code(403);
echo json_encode(['success' => false, 'error' => 'Endpoint deshabilitado']);

