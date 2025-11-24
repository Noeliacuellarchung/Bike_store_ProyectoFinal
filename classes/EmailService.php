<?php
/**
 * Servicio de Email para Bike Store
 * Maneja envío de confirmaciones de compra, notificaciones, etc.
 */

require_once(__DIR__ . '/../config/constants.php');
require_once(__DIR__ . '/../config/db.php');

class EmailService {
    
    private $config;
    private $driver;
    
    public function __construct() {
        $this->config = include(__DIR__ . '/../config/mailer.php');
        $this->driver = $this->config['driver'] ?? 'local';
    }
    
    /**
     * Enviar email de confirmación de compra
     */
    public function enviarConfirmacionCompra($pedido, $items) {
        $subject = "Confirmación de Compra #" . str_pad($pedido['id'], 6, '0', STR_PAD_LEFT);

        // Generar código de rastreo
        $tracking_code = 'TRACK-' . strtoupper(substr(md5(($pedido['id'] ?? '') . ($pedido['fecha_creacion'] ?? '')), 0, 12));

        // Construir tabla de items
        $tablaItems = '';
        foreach ($items as $item) {
            $tablaItems .= '\n                <tr>\n                    <td style="padding: 10px; border-bottom: 1px solid #eee;">' . htmlspecialchars($item['producto_nombre'] ?? 'Producto') . '</td>\n                    <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: center;">' . $item['cantidad'] . '</td>\n                    <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;">Bs. ' . number_format($item['precio'], 2) . '</td>\n                    <td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right;">Bs. ' . number_format($item['precio'] * $item['cantidad'], 2) . '</td>\n                </tr>';
        }

        $body = $this->generarTemplateConfirmacion($pedido, $tablaItems, $tracking_code);

        // Intentar generar PDF server-side (dompdf) y adjuntarlo si está disponible
        $attachments = [];
        $vendorAutoload = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($vendorAutoload)) {
            try {
                require_once $vendorAutoload;
                if (class_exists('\\Dompdf\\Dompdf')) {
                    $dompdf = new \Dompdf\Dompdf();
                    $html = $this->generarTemplateConfirmacion($pedido, $tablaItems, $tracking_code);
                    $dompdf->loadHtml($html);
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();

                    $pdfDir = __DIR__ . '/../uploads/invoices';
                    if (!is_dir($pdfDir)) mkdir($pdfDir, 0755, true);
                    $orderIdentifier = $pedido['id'] ?? $pedido['order_id'] ?? time();
                    $pdfPath = $pdfDir . '/factura_' . $orderIdentifier . '.pdf';
                    file_put_contents($pdfPath, $dompdf->output());
                    if (file_exists($pdfPath)) {
                        $attachments[] = $pdfPath;
                    }
                }
            } catch (Exception $e) {
                error_log('dompdf error: ' . $e->getMessage());
            }
        }

        return $this->enviar(
            $pedido['cliente_email'],
            $subject,
            $body,
            [],
            $attachments
        );
    }
    
    /**
     * Enviar notificación de cambio de estado
     */
    public function enviarNotificacionEstado($pedido, $estadoAnterior, $estadoNuevo) {
        $statusMap = [
            'pendiente' => 'Pedido Pendiente de Confirmación',
            'confirmado' => 'Pedido Confirmado',
            'preparando' => 'Preparando tu Pedido',
            'enviado' => 'Tu Pedido ha sido Enviado',
            'entregado' => 'Pedido Entregado',
            'cancelado' => 'Pedido Cancelado'
        ];
        
        $subject = "Tu Pedido #" . str_pad($pedido['id'], 6, '0', STR_PAD_LEFT) . " - " . ($statusMap[$estadoNuevo] ?? ucfirst($estadoNuevo));
        
        $tracking_code = 'TRACK-' . strtoupper(substr(md5($pedido['id'] . $pedido['fecha_creacion']), 0, 12));
        
        $body = $this->generarTemplateEstado($pedido, $estadoNuevo, $tracking_code);
        
        return $this->enviar(
            $pedido['cliente_email'],
            $subject,
            $body
        );
    }
    
    /**
     * Enviar email de contacto/soporte
     */
    public function enviarContacto($nombre, $email, $asunto, $mensaje) {
        $body = '
            <html>
            <body style="font-family: Arial, sans-serif; background-color: #f5f5f5; padding: 20px;">
                <div style="max-width: 600px; margin: 0 auto; background-color: white; padding: 20px; border-radius: 8px;">
                    <h2 style="color: #0d6efd; border-bottom: 2px solid #0d6efd; padding-bottom: 10px;">Nuevo Mensaje de Contacto</h2>
                    
                    <p><strong>Nombre:</strong> ' . htmlspecialchars($nombre) . '</p>
                    <p><strong>Email:</strong> ' . htmlspecialchars($email) . '</p>
                    <p><strong>Asunto:</strong> ' . htmlspecialchars($asunto) . '</p>
                    
                    <div style="background-color: #f9f9f9; padding: 15px; border-left: 4px solid #0d6efd; margin-top: 20px;">
                        <p><strong>Mensaje:</strong></p>
                        <p>' . nl2br(htmlspecialchars($mensaje)) . '</p>
                    </div>
                    
                    <hr style="margin-top: 30px; border: none; border-top: 1px solid #ddd;">
                    <p style="font-size: 12px; color: #666; text-align: center;">
                        Responde directamente a ' . $email . '
                    </p>
                </div>
            </body>
            </html>
        ';
        
        // Enviar a administrador
        return $this->enviar(
            TIENDA_EMAIL,
            "[CONTACTO] " . $asunto,
            $body,
            ['reply-to' => $email]
        );
    }
    
    /**
     * Generar template de confirmación de compra
     */
    private function generarTemplateConfirmacion($pedido, $tablaItems, $tracking_code) {
        return '
            <html>
            <body style="font-family: Arial, sans-serif; background-color: #f5f5f5; padding: 20px;">
                <div style="max-width: 600px; margin: 0 auto; background-color: white; padding: 30px; border-radius: 8px;">
                    <!-- Header -->
                    <div style="text-align: center; border-bottom: 3px solid #0d6efd; padding-bottom: 20px; margin-bottom: 30px;">
                        <h1 style="color: #0d6efd; margin: 0;">¡Pedido Confirmado!</h1>
                        <p style="color: #666; margin: 5px 0;">Número de pedido: <strong>#' . str_pad($pedido['id'], 6, '0', STR_PAD_LEFT) . '</strong></p>
                    </div>
                    
                    <!-- Greeting -->
                    <p style="color: #333; font-size: 14px; line-height: 1.6;">
                        Hola <strong>' . htmlspecialchars($pedido['cliente_nombre']) . '</strong>,
                    </p>
                    <p style="color: #666; font-size: 14px; line-height: 1.6;">
                        ¡Gracias por tu compra en <strong>' . TIENDA_NOMBRE . '</strong>! Tu pedido ha sido procesado exitosamente.
                    </p>
                    
                    <!-- Tracking Code -->
                    <div style="background-color: #e8f4f8; padding: 15px; border-radius: 5px; margin: 20px 0; text-align: center;">
                        <p style="margin: 0; color: #666; font-size: 12px;">Código de Rastreo</p>
                        <p style="margin: 5px 0; color: #0d6efd; font-size: 18px; font-weight: bold; font-family: monospace;">
                            ' . $tracking_code . '
                        </p>
                    </div>
                    
                    <!-- Detalles del Pedido -->
                    <h3 style="color: #0d6efd; margin-top: 30px; margin-bottom: 15px;">Detalles del Pedido</h3>
                    
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background-color: #f0f0f0;">
                                <th style="padding: 10px; text-align: left; font-weight: bold;">Producto</th>
                                <th style="padding: 10px; text-align: center; font-weight: bold;">Cantidad</th>
                                <th style="padding: 10px; text-align: right; font-weight: bold;">Precio</th>
                                <th style="padding: 10px; text-align: right; font-weight: bold;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ' . $tablaItems . '
                        </tbody>
                    </table>
                    
                    <!-- Totales -->
                    <div style="text-align: right; margin-top: 20px; padding-top: 20px; border-top: 2px solid #ddd;">
                        <p style="margin: 5px 0; color: #666;">
                            <strong>Subtotal:</strong> Bs. ' . number_format($pedido['total'], 2) . '
                        </p>
                        <p style="margin: 5px 0; color: #666;">
                            <strong>Envío:</strong> <span style="color: #28a745;">Gratis</span>
                        </p>
                        <p style="margin-top: 15px; font-size: 18px; color: #0d6efd;">
                            <strong>TOTAL: Bs. ' . number_format($pedido['total'], 2) . '</strong>
                        </p>
                    </div>
                    
                    <!-- Información de Envío -->
                    <div style="background-color: #f9f9f9; padding: 15px; border-radius: 5px; margin-top: 20px;">
                        <h4 style="color: #333; margin-top: 0;">Dirección de Envío:</h4>
                        <p style="margin: 0; color: #666;">
                            ' . htmlspecialchars($pedido['cliente_direccion']) . '<br>
                            Teléfono: ' . htmlspecialchars($pedido['cliente_telefono']) . '
                        </p>
                    </div>
                    
                    <!-- Próximos Pasos -->
                    <div style="background-color: #e3f2fd; padding: 15px; border-left: 4px solid #0d6efd; margin-top: 20px;">
                        <h4 style="color: #0d6efd; margin-top: 0;">Próximos Pasos:</h4>
                        <ol style="color: #333; font-size: 14px; line-height: 1.8;">
                            <li>Recibirás una confirmación de tu método de pago</li>
                            <li>Tu pedido será preparado en las próximas horas</li>
                            <li>Te notificaremos cuando tu paquete sea enviado</li>
                            <li>Podrás rastrear tu pedido usando el código: <strong>' . $tracking_code . '</strong></li>
                        </ol>
                    </div>
                    
                    <!-- Footer -->
                    <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                        <p style="color: #666; font-size: 12px; margin: 5px 0;">
                            Si tienes preguntas, contactanos:
                        </p>
                        <p style="color: #0d6efd; font-size: 12px; margin: 5px 0;">
                            <strong>Teléfono:</strong> ' . TIENDA_TELEFONO . '<br>
                            <strong>Email:</strong> ' . TIENDA_EMAIL . '
                        </p>
                        <p style="color: #666; font-size: 11px; margin-top: 15px;">
                            © ' . date('Y') . ' ' . TIENDA_NOMBRE . '. Todos los derechos reservados.
                        </p>
                    </div>
                </div>
            </body>
            </html>
        ';
    }
    
    /**
     * Generar template de cambio de estado
     */
    private function generarTemplateEstado($pedido, $estadoNuevo, $tracking_code) {
        $statusMessages = [
            'pendiente' => 'Tu pedido está pendiente de confirmación del pago.',
            'confirmado' => 'Tu pedido ha sido confirmado. Pronto comenzaremos a prepararlo.',
            'preparando' => 'Tu pedido está siendo preparado con cuidado para ser enviado.',
            'enviado' => 'Tu pedido ha sido enviado. Recibirá el paquete en breve.',
            'entregado' => 'Tu pedido ha sido entregado. ¡Esperamos disfrutes tu compra!',
            'cancelado' => 'Tu pedido ha sido cancelado. Si tienes preguntas, contactanos.'
        ];
        
        $statusIcons = [
            'pendiente' => '⏳',
            'confirmado' => '✓',
            'preparando' => '📦',
            'enviado' => '🚚',
            'entregado' => '✓✓',
            'cancelado' => '✗'
        ];
        
        return '
            <html>
            <body style="font-family: Arial, sans-serif; background-color: #f5f5f5; padding: 20px;">
                <div style="max-width: 600px; margin: 0 auto; background-color: white; padding: 30px; border-radius: 8px;">
                    <!-- Header -->
                    <div style="text-align: center; border-bottom: 3px solid #0d6efd; padding-bottom: 20px; margin-bottom: 30px;">
                        <p style="font-size: 32px; margin: 0;">' . $statusIcons[$estadoNuevo] . '</p>
                        <h1 style="color: #0d6efd; margin: 10px 0;">Actualización del Pedido</h1>
                        <p style="color: #666; margin: 5px 0;">Pedido #' . str_pad($pedido['id'], 6, '0', STR_PAD_LEFT) . '</p>
                    </div>
                    
                    <!-- Message -->
                    <p style="color: #333; font-size: 14px; line-height: 1.6;">
                        Hola <strong>' . htmlspecialchars($pedido['cliente_nombre']) . '</strong>,
                    </p>
                    <p style="color: #666; font-size: 14px; line-height: 1.6;">
                        ' . $statusMessages[$estadoNuevo] . '
                    </p>
                    
                    <!-- Tracking Info -->
                    <div style="background-color: #f0f8ff; padding: 15px; border-radius: 5px; margin: 20px 0;">
                        <p style="margin: 0 0 10px 0; color: #666; font-size: 12px;">Código de Rastreo:</p>
                        <p style="margin: 0; color: #0d6efd; font-size: 16px; font-weight: bold; font-family: monospace;">
                            ' . $tracking_code . '
                        </p>
                    </div>
                    
                    <!-- Estado -->
                    <div style="text-align: center; margin: 20px 0; padding: 20px; background-color: #f9f9f9; border-radius: 5px;">
                        <p style="margin: 0; color: #666; font-size: 12px;">Estado Actual:</p>
                        <p style="margin: 10px 0; font-size: 18px; font-weight: bold; color: #0d6efd;">
                            ' . ucfirst($estadoNuevo) . '
                        </p>
                    </div>
                    
                    <!-- Support -->
                    <div style="background-color: #f5f5f5; padding: 15px; border-radius: 5px; margin-top: 20px;">
                        <p style="margin-top: 0; color: #666; font-size: 13px;">
                            ¿Preguntas sobre tu pedido? Contactanos:
                        </p>
                        <p style="margin: 0; color: #0d6efd; font-size: 12px;">
                            📞 ' . TIENDA_TELEFONO . '<br>
                            📧 ' . TIENDA_EMAIL . '
                        </p>
                    </div>
                    
                    <!-- Footer -->
                    <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                        <p style="color: #666; font-size: 11px; margin: 0;">
                            © ' . date('Y') . ' ' . TIENDA_NOMBRE . '. Todos los derechos reservados.
                        </p>
                    </div>
                </div>
            </body>
            </html>
        ';
    }
    
    /**
     * Enviar email (método base)
     */
    private function enviar($to, $subject, $body, $headers = [], $attachments = []) {
        // Intentar usar PHPMailer si está disponible (instalado con Composer)
        $vendorAutoload = __DIR__ . '/../vendor/autoload.php';
        if (file_exists($vendorAutoload)) {
            try {
                require_once $vendorAutoload;
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);

                if ($this->driver === 'smtp') {
                    $smtp = $this->config['smtp'] ?? [];
                    $mail->isSMTP();
                    $mail->Host = $smtp['host'] ?? 'localhost';
                    $mail->Port = $smtp['port'] ?? 25;
                    if (!empty($smtp['encryption'])) {
                        $mail->SMTPSecure = $smtp['encryption'];
                    }
                    if (!empty($smtp['username'])) {
                        $mail->SMTPAuth = true;
                        $mail->Username = $smtp['username'];
                        $mail->Password = $smtp['password'];
                    }
                }

                $fromAddress = $this->config['from']['address'] ?? TIENDA_EMAIL;
                $fromName = $this->config['from']['name'] ?? TIENDA_NOMBRE;

                $mail->setFrom($fromAddress, $fromName);
                $mail->addAddress($to);
                if (!empty($headers['reply-to'])) {
                    $mail->addReplyTo($headers['reply-to']);
                } else {
                    $mail->addReplyTo($this->config['reply_to']['address'], $this->config['reply_to']['name']);
                }

                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body = $body;

                // Adjuntar archivos si existen
                if (!empty($attachments) && is_array($attachments)) {
                    foreach ($attachments as $att) {
                        if (is_string($att) && file_exists($att)) {
                            $mail->addAttachment($att);
                        }
                    }
                }

                $mail->send();
                error_log("PHPMailer: Email enviado a {$to}: {$subject} [OK]");
                return true;
            } catch (Exception $e) {
                error_log('PHPMailer error: ' . $e->getMessage());
                // si PHPMailer falla, caerá al fallback mail()
            }
        }

        // Fallback a mail() de PHP
        $defaultHeaders = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . ($this->config['from']['name'] ?? TIENDA_NOMBRE) . ' <' . ($this->config['from']['address'] ?? TIENDA_EMAIL) . '>',
            'Reply-To: ' . ($this->config['reply_to']['address'] ?? TIENDA_EMAIL)
        ];
        $allHeaders = array_merge($defaultHeaders, $headers);

        try {
            $result = mail($to, $subject, $body, implode("\r\n", $allHeaders));
            error_log("mail(): Email enviado a {$to}: {$subject} [" . ($result ? 'OK' : 'FAIL') . "]");
            return $result;
        } catch (Exception $e) {
            error_log("Error enviando email (mail()): " . $e->getMessage());
            return false;
        }
    }
}

// Exportar función helper
function enviar_email($tipo, $datos) {
    $mailer = new EmailService();
    
    switch ($tipo) {
        case 'confirmacion':
            return $mailer->enviarConfirmacionCompra($datos['pedido'], $datos['items']);
        
        case 'estado':
            return $mailer->enviarNotificacionEstado($datos['pedido'], $datos['estado_anterior'], $datos['estado_nuevo']);
        
        case 'contacto':
            return $mailer->enviarContacto($datos['nombre'], $datos['email'], $datos['asunto'], $datos['mensaje']);
        
        default:
            return false;
    }
}
