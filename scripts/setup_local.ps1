# Setup local dev: installs Composer dependencies (if composer present) and suggests MailHog
# Usage: Open PowerShell as Administrator and run:
#   .\scripts\setup_local.ps1

$projectRoot = Split-Path -Parent $MyInvocation.MyCommand.Definition
Write-Host "Project root: $projectRoot"

# Composer install
if (Get-Command composer -ErrorAction SilentlyContinue) {
    Write-Host "Running composer install..."
    Push-Location $projectRoot
    composer install
    Pop-Location
} elseif (Test-Path "$projectRoot\composer.phar") {
    Write-Host "Running php composer.phar install..."
    Push-Location $projectRoot
    php composer.phar install
    Pop-Location
} else {
    Write-Host "Composer not found. Please install Composer or run the installer steps in README_PDF_EMAIL.md"
}

Write-Host "\nMailHog suggestion:" 
Write-Host "- Download MailHog: https://github.com/mailhog/MailHog/releases" 
Write-Host "- Run MailHog.exe and open http://localhost:8025 to view emails." 
Write-Host "\nTo set temporary env vars for this PowerShell session, run (example):"
Write-Host "`$env:MAIL_DRIVER = 'smtp'"
Write-Host "`$env:MAIL_HOST = 'localhost'"
Write-Host "`$env:MAIL_PORT = '1025'"
Write-Host "`$env:MAIL_FROM_ADDRESS = 'no-reply@tudominio.test'"
Write-Host "`$env:MAIL_FROM_NAME = 'Mi Tienda'"
Write-Host "\nAfter composer install and MailHog running, create a test order and verify the PDF/email flow."