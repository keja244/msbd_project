<#
.SYNOPSIS
    Skrip restore database MySQL untuk proyek msbd_project.
#>
param(
    [Parameter(Mandatory = $true)]
    [string]$SqlFile,
    [string]$DbHost = "127.0.0.1",
    [int]$DbPort = 3306,
    [string]$DbName = "msbd_project",
    [string]$DbUser = "root"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $SqlFile)) {
    Write-Error "File backup tidak ditemukan: $SqlFile"
    exit 1
}

$mysqlCmd = Get-Command mysql -ErrorAction SilentlyContinue
if (-not $mysqlCmd) {
    $laragonMysql = Get-ChildItem -Path "C:\laragon\bin\mysql" -Filter "mysql.exe" -Recurse -ErrorAction SilentlyContinue | Select-Object -First 1
    if ($laragonMysql) {
        $mysqlExe = $laragonMysql.FullName
    } else {
        Write-Error "mysql.exe tidak ditemukan di PATH maupun C:\laragon\bin\mysql."
        exit 1
    }
} else {
    $mysqlExe = $mysqlCmd.Source
}

Write-Host "[INFO] Memulihkan database '$DbName' dari '$SqlFile'..."
Get-Content -Path $SqlFile -Raw -Encoding UTF8 | & $mysqlExe "--host=$DbHost" "--port=$DbPort" "--user=$DbUser" "--default-character-set=utf8mb4" $DbName

if ($LASTEXITCODE -ne 0) {
    Write-Error "[ERROR] Restore gagal dengan exit code $LASTEXITCODE."
    exit $LASTEXITCODE
}

Write-Host "[OK] Restore database '$DbName' selesai."
