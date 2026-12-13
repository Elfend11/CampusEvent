param(
    [string]$MysqlDump = 'D:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe',
    [string]$BackupDirectory = 'D:\laragon\backups\campusevent',
    [string]$HostName = '127.0.0.1',
    [string]$Port = '3306',
    [string]$Database = 'campusevent',
    [string]$Username = 'root',
    [switch]$AllowEmptyPassword
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

if (-not (Test-Path -LiteralPath $MysqlDump)) {
    throw "mysqldump not found: $MysqlDump"
}

if ([string]::IsNullOrWhiteSpace($env:CAMPUSEVENT_DB_PASSWORD) -and -not $AllowEmptyPassword) {
    throw 'CAMPUSEVENT_DB_PASSWORD environment variable is required.'
}

New-Item -ItemType Directory -Force -Path $BackupDirectory | Out-Null
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$backup = Join-Path $BackupDirectory ("campusevent-full-$stamp.sql")
$optionFile = Join-Path ([System.IO.Path]::GetTempPath()) ("campusevent-mysqldump-$([guid]::NewGuid()).cnf")

try {
    @(
        '[client]'
        ("host=$HostName")
        ("port=$Port")
        ("user=$Username")
        ("password=$env:CAMPUSEVENT_DB_PASSWORD")
    ) | Set-Content -LiteralPath $optionFile -Encoding ASCII

    & $MysqlDump `
        "--defaults-extra-file=$optionFile" `
        '--single-transaction' `
        '--routines' `
        '--triggers' `
        '--events' `
        '--hex-blob' `
        '--default-character-set=utf8mb4' `
        '--set-gtid-purged=OFF' `
        $Database `
        "--result-file=$backup"

    if ($LASTEXITCODE -ne 0) {
        throw "mysqldump exited with code $LASTEXITCODE"
    }

    $hash = Get-FileHash -LiteralPath $backup -Algorithm SHA256
    Write-Output "BACKUP=$backup"
    Write-Output "SIZE=$((Get-Item -LiteralPath $backup).Length)"
    Write-Output "SHA256=$($hash.Hash)"
}
finally {
    Remove-Item -LiteralPath $optionFile -Force -ErrorAction SilentlyContinue
}
