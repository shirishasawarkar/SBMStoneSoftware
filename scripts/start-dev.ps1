$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$FrontendDir = Join-Path $RepoRoot "frontend"

Write-Host "=== SBM Stone Local Dev Check ==="
Write-Host "1. Ensure Apache & MySQL are running in C:\xampp\xampp-control.exe"
Write-Host "2. Backend Health URL: http://localhost/SBM/backend/public/v1/health (or /sbm-stone/backend/public/v1/health)"
Write-Host "3. Starting Astro frontend at http://localhost:4321..."

Push-Location $FrontendDir
try {
    $env:ASTRO_TELEMETRY_DISABLED = "1"
    npm run dev
} finally {
    Pop-Location
}
