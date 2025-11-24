<?php
// Endpoint de salud para verificar que la carpeta `api/` es accesible
header('Content-Type: application/json; charset=utf-8');

$remote = $_SERVER['REMOTE_ADDR'] ?? '';
$allowed = ['127.0.0.1', '::1', 'localhost', '::ffff:127.0.0.1'];
if (!in_array($remote, $allowed)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acceso denegado. Sólo localhost.','remote'=>$remote]);
    exit();
}

$files = [];
foreach (scandir(__DIR__) as $f) {
    if (is_file(__DIR__ . '/' . $f) && $f !== basename(__FILE__)) {
        $files[] = $f;
    }
}

echo json_encode([
    'success' => true,
    'message' => 'API folder reachable',
    'remote' => $remote,
    'files' => $files
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
