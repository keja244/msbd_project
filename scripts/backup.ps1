<#
.SYNOPSIS
    Skrip backup otomatis database MySQL untuk proyek msbd_project (Laragon/Windows).
    Menyertakan tabel, data, View, Stored Procedure, Stored Function, dan Trigger.
#>
param(
    [string]$DbHost = "127.0.0.1",
    [int]$DbPort = 3306,
    [string]$DbName = "msbd_project",
    [string]$DbUser = "root",
    [string]$BackupDir = "storage\backups",
    [int]$RetainDays = 14
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $BackupDir)) {
    New-Item -ItemType Directory -Path $BackupDir -Force | Out-Null
}

$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$outFile = Join-Path $BackupDir "${DbName}_${timestamp}.sql"

$mysqldump = Get-Command mysqldump -ErrorAction SilentlyContinue
if (-not $mysqldump) {
    $laragonDump = Get-ChildItem -Path "C:\laragon\bin\mysql" -Filter "mysqldump.exe" -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($laragonDump) {
        $mysqldumpExe = $laragonDump.FullName
    } else {
        Write-Error "mysqldump.exe tidak ditemukan di PATH maupun C:\laragon\bin\mysql."
        exit 1
    }
} else {
    $mysqldumpExe = $mysqldump.Source
}

Write-Host "[INFO] Memulai backup database '$DbName' ke '$outFile'..."
$args = @(
    "--host=$DbHost",
    "--port=$DbPort",
    "--user=$DbUser",
    "--single-transaction",
    "--routines",
    "--triggers",
    "--events",
    "--default-character-set=utf8mb4",
    "--result-file=$outFile",
    $DbName
)

& $mysqldumpExe @args
if ($LASTEXITCODE -ne 0) {
    Write-Error "[ERROR] mysqldump gagal dengan exit code $LASTEXITCODE."
    exit $LASTEXITCODE
}

$sizeKB = [math]::Round((Get-Item $outFile).Length / 1KB, 2)
Write-Host "[OK] Backup selesai ($sizeKB KB): $outFile"

# Hapus backup lama melebihi Retensi
$cutoff = (Get-Date).AddDays(-$RetainDays)
Get-ChildItem -Path $BackupDir -Filter "${DbName}_*.sql" |
    Where-Object { $_.LastWriteTime -lt $cutoff } |
    ForEach-Object {
        Remove-Item $_.FullName -Force
        Write-Host "[CLEANUP] Menghapus backup lama: $($_.Name)"
    }
