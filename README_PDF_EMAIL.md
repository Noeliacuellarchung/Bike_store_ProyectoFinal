Requisitos y pasos para activar PDF server-side y envío de emails

Resumen
- Para que la generación de PDF server-side y el envío con SMTP funcionen debes instalar dependencias con Composer.
- Archivos relevantes:
  - `composer.json` (ya creado con `phpmailer/phpmailer` y `dompdf/dompdf`)
  - `config/mailer.php` (lee variables de entorno)
  - `api/generar_pdf_dompdf.php` (endpoint para descargar PDF server-side)
  - `classes/EmailService.php` (genera PDF y adjunta al enviar confirmación cuando dompdf+PHPMailer están disponibles)

Instalar dependencias (Windows / PowerShell)
1. Abre PowerShell y navega a la carpeta del proyecto:

```powershell
cd C:\xampp\htdocs\bike_storev1
```

2. Ejecuta Composer (si tienes Composer instalado globalmente):

```powershell
composer install
```

Si no tienes Composer instalado, puedes descargar el instalador desde https://getcomposer.org/download/ o usar este método (requiere PHP en PATH):

```powershell
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php -r "unlink('composer-setup.php');"
php composer.phar install
```

Configurar MailHog (recomendado para desarrollo local)
- MailHog es una herramienta para capturar emails enviados por aplicaciones en desarrollo sin enviarlos a la Internet.
- Descarga MailHog para Windows (release) desde https://github.com/mailhog/MailHog/releases
- Ejecuta MailHog (doble click o desde PowerShell):

```powershell
# si descargaste MailHog.exe en alguna carpeta
\path\to\MailHog.exe
# abre interface web en http://localhost:8025
```

- Configura `config/mailer.php` con las siguientes variables de entorno (ejemplo):

```powershell
$env:MAIL_DRIVER = 'smtp'
$env:MAIL_HOST = 'localhost'
$env:MAIL_PORT = '1025'
$env:MAIL_ENCRYPTION = ''
$env:MAIL_USERNAME = ''
$env:MAIL_PASSWORD = ''
$env:MAIL_FROM_ADDRESS = 'no-reply@tudominio.test'
$env:MAIL_FROM_NAME = 'Mi Tienda'
```

(En Windows puedes poner estas variables en el sistema o lanzando PowerShell con ellas definidas.)

Probar flujo
1. Con Composer instalado y MailHog corriendo, crea un pedido en la app mediante la UI.
2. Revisa la página de confirmación: al hacer clic en "Descargar PDF" intentará generar el PDF server-side (`api/generar_pdf_dompdf.php`). Si dompdf está instalado, el PDF se descargará y se guardará en `uploads/invoices`.
3. Revisa MailHog UI en `http://localhost:8025` para ver el correo de confirmación (adjunto PDF si todo está configurado).

Notas de depuración
- Si `composer install` no se ejecutó, la aplicación usará el fallback client-side (`api/generar_pdf.php` + html2pdf) para descargar el PDF.
- Verifica `uploads/invoices` tiene permisos de escritura por el usuario que ejecuta Apache/XAMPP.
- Si los emails no aparecen en MailHog, revisa `config/mailer.php` y asegúrate de usar `driver: smtp` y puerto `1025` para MailHog.

Si quieres, puedo crear un archivo `.env.example` o un script PowerShell que configure variables temporales antes de ejecutar el servidor.¿Deseas que cree un `.env.example` y un pequeño `scripts/setup_local.ps1` para automatizar esto?