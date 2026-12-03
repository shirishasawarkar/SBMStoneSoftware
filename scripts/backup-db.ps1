$ErrorActionPreference = "Stop"
$RepoRoot = Split-Path -Parent $PSScriptRoot
$MysqlDump = "C:\xampp\mysql\bin\mysqldump.exe"

if (-not (Test-Path $MysqlDump)) {
    Write-Error "mysqldump not found at $MysqlDump"
}

$Timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$BackupDir = Join-Path $RepoRoot "database\backups"
$OutFile = Join-Path $BackupDir "sbm_stone_$Timestamp.sql"

Write-Host "Creating MariaDB backup at $OutFile..."
& $MysqlDump -u root --single-transaction --routines --triggers sbm_stone | Out-File -FilePath $OutFile -Encoding utf8
Write-Host "Backup created successfully."
