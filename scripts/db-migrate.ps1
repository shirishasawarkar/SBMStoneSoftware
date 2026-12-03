$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$PhpExe = "C:\xampp\php\php.exe"

if (-not (Test-Path $PhpExe)) {
    Write-Error "XAMPP PHP not found at $PhpExe"
}

& $PhpExe (Join-Path $RepoRoot "database\migrate.php")
