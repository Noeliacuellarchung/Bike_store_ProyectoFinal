<?php
// Archivo de diagnóstico rápido. Abre en el navegador:
// http://localhost/bike_storev1/test_server.php
header('Content-Type: text/plain; charset=utf-8');
echo "TEST_SERVER OK\n";
echo "Document root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'unknown') . "\n";
echo "Requested script: " . ($_SERVER['SCRIPT_NAME'] ?? 'unknown') . "\n";
echo "Current working dir: " . getcwd() . "\n\n";

echo "Files in project root:\n";
$files = scandir(__DIR__);
foreach ($files as $f) {
    echo " - $f\n";
}

echo "\nFiles in api/:\n";
$apiFiles = @scandir(__DIR__ . '/api');
if ($apiFiles === false) {
    echo " (no se puede leer api/ )\n";
} else {
    foreach ($apiFiles as $f) {
        echo " - $f\n";
    }
}

echo "\nPHP version: " . PHP_VERSION . "\n";
