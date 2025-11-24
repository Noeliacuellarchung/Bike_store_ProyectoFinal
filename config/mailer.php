<?php
/**
 * Configuración de PHPMailer para envío de emails
 * Esta es la configuración por defecto con Mailgun/SendGrid
 * Para desarrollo local, usa SMTP con credenciales reales
 */
// Cargar .env si está disponible (vlucas/phpdotenv)
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
    if (class_exists('Dotenv\\Dotenv')) {
        try {
        $dotenv = \Dotenv\Dotenv::createImmutable(dirname(__DIR__));
            $dotenv->safeLoad();
        } catch (Exception $e) {
            // ignorar si no hay .env
        }
    }
}

return [
    // OPCIÓN 1: SMTP Local (Desarrollo con Mailhog/MailCatcher)
    'driver' => getenv('MAIL_DRIVER') ?: 'local', // 'local', 'smtp', 'sendgrid', 'mailgun'
    
    // SMTP Configuration (para desarrollo)
    'smtp' => [
        'host' => getenv('MAIL_HOST') ?: 'localhost',
        'port' => getenv('MAIL_PORT') ?: 1025, // Puerto Mailhog
        'encryption' => getenv('MAIL_ENCRYPTION') ?: null,
        'username' => getenv('MAIL_USERNAME') ?: null,
        'password' => getenv('MAIL_PASSWORD') ?: null,
        'from' => [
            'address' => getenv('MAIL_FROM_ADDRESS') ?: TIENDA_EMAIL,
            'name' => getenv('MAIL_FROM_NAME') ?: TIENDA_NOMBRE
        ]
    ],

    // SendGrid Configuration (Producción)
    'sendgrid' => [
        'api_key' => getenv('SENDGRID_API_KEY') ?: 'tu-api-key-aqui'
    ],

    // Mailgun Configuration (Producción)
    'mailgun' => [
        'api_key' => getenv('MAILGUN_API_KEY') ?: 'tu-api-key-aqui',
        'domain' => getenv('MAILGUN_DOMAIN') ?: 'mg.ejemplo.com',
        'endpoint' => getenv('MAILGUN_ENDPOINT') ?: 'api.mailgun.net'
    ],

    // Configuración general
    'from' => [
        'address' => getenv('MAIL_FROM_ADDRESS') ?: TIENDA_EMAIL,
        'name' => getenv('MAIL_FROM_NAME') ?: TIENDA_NOMBRE
    ],
    
    'reply_to' => [
        'address' => TIENDA_EMAIL,
        'name' => 'Soporte ' . TIENDA_NOMBRE
    ]
];
