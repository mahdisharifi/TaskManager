param(
    [string]$XamppRoot = 'C:\xampp',
    [string]$ServerName = 'taskmanager.local'
)

$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$Php = Join-Path $XamppRoot 'php\php.exe'
$Composer = (Get-Command composer -ErrorAction Stop).Source
$Npm = (Get-Command npm -ErrorAction Stop).Source
$VhostFile = Join-Path $ProjectRoot 'deploy\xampp-vhost.conf'

function Invoke-Checked {
    param([string]$File, [string[]]$Arguments)
    & $File @Arguments
    if ($LASTEXITCODE -ne 0) { throw "Command failed ($LASTEXITCODE): $File $($Arguments -join ' ')" }
}

if (-not (Test-Path (Join-Path $ProjectRoot 'artisan'))) { throw 'Run this script from the Laravel project folder.' }
if (-not (Test-Path $Php)) { throw "XAMPP PHP was not found at $Php. Pass -XamppRoot if XAMPP is installed elsewhere." }
if (-not (Get-Process -Name mysqld -ErrorAction SilentlyContinue)) { throw 'XAMPP MySQL is not running. Start MySQL from XAMPP Control Panel, then run this script again.' }
if (-not (Get-Process -Name httpd -ErrorAction SilentlyContinue)) { throw 'XAMPP Apache is not running. Start Apache from XAMPP Control Panel, then run this script again.' }

Push-Location $ProjectRoot
$OriginalPath = $env:PATH
try {
    # Composer's Windows shim runs `php` from PATH. Prefer the PHP bundled with XAMPP.
    $env:PATH = "$XamppRoot\php;$OriginalPath"

    if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }

    Write-Host 'Installing PHP dependencies...' -ForegroundColor Cyan
    Invoke-Checked $Composer @('install', '--no-interaction', '--prefer-dist')

    Write-Host 'Installing frontend dependencies and building assets...' -ForegroundColor Cyan
    Invoke-Checked $Npm @('ci')
    Invoke-Checked $Npm @('run', 'build')

    if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=base64:.+' -Quiet)) {
        Invoke-Checked $Php @('artisan', 'key:generate', '--force')
    }

    Write-Host 'Checking MySQL and applying migrations...' -ForegroundColor Cyan
    Invoke-Checked $Php @('artisan', 'migrate', '--force')

    $StorageLink = Join-Path $ProjectRoot 'public\storage'
    if (-not (Test-Path $StorageLink)) {
        Invoke-Checked $Php @('artisan', 'storage:link')
    } else {
        Write-Host 'public/storage already exists; leaving it unchanged.' -ForegroundColor DarkGray
    }

    Invoke-Checked $Php @('artisan', 'optimize:clear')

    New-Item -ItemType Directory -Force -Path (Split-Path -Parent $VhostFile) | Out-Null
    $PublicPath = (Join-Path $ProjectRoot 'public').Replace('\', '/')
    @"
<VirtualHost *:80>
    ServerName $ServerName
    DocumentRoot "$PublicPath"
    <Directory "$PublicPath">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
"@ | Set-Content -LiteralPath $VhostFile -Encoding utf8

    Write-Host "Prepared. Add $VhostFile to XAMPP's httpd-vhosts.conf, add 127.0.0.1 $ServerName to the Windows hosts file, then restart Apache." -ForegroundColor Green
    Write-Host "The app will be available at http://$ServerName/" -ForegroundColor Green
} finally {
    $env:PATH = $OriginalPath
    Pop-Location
}
