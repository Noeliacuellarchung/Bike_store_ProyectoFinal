<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Dompdf\Dompdf;

$dompdf = new Dompdf();
$dompdf->loadHtml('<h1>Prueba PDF</h1><p>Esto es una prueba de dompdf.</p>');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$pdfDir = __DIR__ . '/../uploads/invoices';
if (!is_dir($pdfDir)) mkdir($pdfDir, 0755, true);
$path = $pdfDir . '/test_pdf_' . time() . '.pdf';
file_put_contents($path, $dompdf->output());
echo "Generated: $path\n";
