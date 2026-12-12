<#
.SYNOPSIS
    Starts XAMPP backend services (Apache + MariaDB check) and exposes ROOTIFY wirelessly
    without requiring a USB cable connection to the Android phone.
#>

$ErrorActionPreference = "Continue"

Write-Host "=== ROOTIFY Wireless Backend Launcher ===" -ForegroundColor Green

# 1. Verify Apache (Port 80) and MariaDB (Port 3306)
$apacheUp = Test-NetConnection -ComputerName 127.0.0.1 -Port 80 -InformationLevel Quiet
$mysqlUp  = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -InformationLevel Quiet

if (-not $apacheUp) {
    Write-Host "Starting XAMPP Apache..." -ForegroundColor Yellow
    Start-Process -FilePath "C:\xampp\apache\bin\httpd.exe" -WindowStyle Hidden
    Start-Sleep -Seconds 2
}
if (-not $mysqlUp) {
    Write-Host "Starting XAMPP MariaDB..." -ForegroundColor Yellow
    Start-Process -FilePath "C:\xampp\mysql\bin\mysqld.exe" -ArgumentList '--defaults-file=C:\xampp\mysql\bin\my.ini', '--standalone' -WindowStyle Hidden
    Start-Sleep -Seconds 3
}

$health = curl.exe -s "http://127.0.0.1/ROOTIFY/BACKEND/api/health.php"
Write-Host "Local Health Check: $health"

# 2. Show local Wi-Fi / Hotspot IPs for direct LAN connection (no internet tunnel needed)
$ips = Get-NetIPAddress -AddressFamily IPv4 |
    Where-Object { $_.InterfaceAlias -notmatch "Loopback" -and $_.IPAddress -notmatch "^169\.254\." } |
    Select-Object -ExpandProperty IPAddress
Write-Host ""
Write-Host "Local LAN / Hotspot API URLs (auto-detected by phone on same Wi-Fi/Hotspot):" -ForegroundColor Cyan
foreach ($ip in $ips) {
    Write-Host "  http://$ip/ROOTIFY/BACKEND/api/"
}

# 3. Start Cloudflare HTTPS Tunnel if cloudflared is installed (works on mobile data anywhere)
$cf = Join-Path $env:LOCALAPPDATA "Programs\cloudflared\cloudflared.exe"
if (-not (Test-Path $cf)) {
    $cmd = Get-Command cloudflared -ErrorAction SilentlyContinue
    if ($cmd) { $cf = $cmd.Source }
}

if (Test-Path $cf) {
    Write-Host ""
    Write-Host "Starting Cloudflare HTTPS Tunnel -> http://127.0.0.1:80 ..." -ForegroundColor Green
    Write-Host "Look for the https://*.trycloudflare.com URL below (keep this window open):" -ForegroundColor Yellow
    & $cf tunnel --url http://127.0.0.1:80 --protocol http2 --no-autoupdate
} else {
    Write-Host ""
    Write-Host "Note: cloudflared not found at $cf. Connect your phone to your laptop Wi-Fi/Hotspot to use the LAN URLs above." -ForegroundColor Yellow
}
