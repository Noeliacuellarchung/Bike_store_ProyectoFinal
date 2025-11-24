<?php
require_once __DIR__ . '/../vendor/autoload.php';
$hasDompdf = class_exists('\Dompdf\\Dompdf') ? 'yes' : 'no';
$hasPHPMailer = class_exists('PHPMailer\\PHPMailer\\PHPMailer') ? 'yes' : 'no';
echo "dompdf: $hasDompdf\n";
echo "PHPMailer: $hasPHPMailer\n";
$version = Composer\InstalledVersions::getVersion('dompdf/dompdf');
echo "dompdf version: " . ($version ?? 'unknown') . "\n";
$pmv = Composer\InstalledVersions::getVersion('phpmailer/phpmailer');
echo "phpmailer version: " . ($pmv ?? 'unknown') . "\n";
