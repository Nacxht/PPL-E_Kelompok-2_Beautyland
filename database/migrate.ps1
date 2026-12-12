$ErrorActionPreference = 'Stop'

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$RootDir = Split-Path -Parent $ScriptDir
$EnvFile = Join-Path $RootDir '.env'
$MigrationsDir = Join-Path $ScriptDir 'migrations'

if (-not (Test-Path -LiteralPath $EnvFile)) {
    Write-Error "File .env tidak ditemukan di $EnvFile. Salin .env.example menjadi .env terlebih dahulu."
    exit 1
}

if (-not (Test-Path -LiteralPath $MigrationsDir)) {
    Write-Error "Folder migrasi tidak ditemukan di $MigrationsDir"
    exit 1
}

function Find-MysqlExe {
    $cmd = Get-Command mysql -ErrorAction SilentlyContinue
    if ($cmd) {
        return $cmd.Source
    }

    $candidates = @(
        'C:\xampp\mysql\bin\mysql.exe',
        'D:\xampp\mysql\bin\mysql.exe',
        'C:\laragon\bin\mysql\*\bin\mysql.exe',
        'C:\Program Files\MySQL\MySQL Server *\bin\mysql.exe',
        'C:\Program Files\MariaDB *\bin\mysql.exe'
    )

    foreach ($pattern in $candidates) {
        $found = Get-ChildItem -Path $pattern -ErrorAction SilentlyContinue | Select-Object -First 1
        if ($found) {
            return $found.FullName
        }
    }

    return $null
}

$MysqlExe = Find-MysqlExe
if (-not $MysqlExe) {
    Write-Error "mysql.exe tidak ditemukan di PATH maupun folder default XAMPP/Laragon/MySQL. Tambahkan folder bin MySQL ke PATH."
    exit 1
}

$DbHost = 'localhost'
$DbName = 'beautyland'
$DbUser = 'root'
$DbPass = ''

foreach ($rawLine in Get-Content -LiteralPath $EnvFile -Encoding UTF8) {
    $trimmed = $rawLine.Trim()
    if ([string]::IsNullOrEmpty($trimmed) -or $trimmed.StartsWith('#') -or -not $trimmed.Contains('=')) {
        continue
    }

    $parts = $trimmed.Split('=', 2)
    $key = $parts[0].Trim()
    $val = $parts[1].Trim()

    if ($val.Length -ge 2) {
        if (($val.StartsWith('"') -and $val.EndsWith('"')) -or ($val.StartsWith("'") -and $val.EndsWith("'"))) {
            $val = $val.Substring(1, $val.Length - 2)
        }
    }

    switch ($key) {
        'DB_HOST' { if (-not [string]::IsNullOrEmpty($val)) { $DbHost = $val } }
        'DB_NAME' { if (-not [string]::IsNullOrEmpty($val)) { $DbName = $val } }
        'DB_USER' { if (-not [string]::IsNullOrEmpty($val)) { $DbUser = $val } }
        'DB_PASS' { $DbPass = $val }
    }
}

$prevMysqlPwd = $env:MYSQL_PWD
if (-not [string]::IsNullOrEmpty($DbPass)) {
    $env:MYSQL_PWD = $DbPass
} else {
    Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
}

try {
    $baseArgs = @('-h', $DbHost, '-u', $DbUser, '--default-character-set=utf8mb4')

    Write-Host "Membuat database '$DbName' jika belum ada (host: $DbHost, user: $DbUser)..."
    & $MysqlExe @baseArgs -e "CREATE DATABASE IF NOT EXISTS ``$DbName`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($LASTEXITCODE -ne 0) {
        throw "Gagal membuat database '$DbName' (exit code: $LASTEXITCODE)."
    }

    $migrationFiles = Get-ChildItem -LiteralPath $MigrationsDir -Filter '*.sql' | Sort-Object Name
    if (-not $migrationFiles -or $migrationFiles.Count -eq 0) {
        throw "Tidak ada file .sql di $MigrationsDir"
    }

    foreach ($file in $migrationFiles) {
        Write-Host "Menjalankan migrasi: $($file.Name)"
        $proc = Start-Process -FilePath $MysqlExe `
            -ArgumentList ($baseArgs + @($DbName)) `
            -RedirectStandardInput $file.FullName `
            -NoNewWindow `
            -Wait `
            -PassThru

        if ($proc.ExitCode -ne 0) {
            throw "Migrasi gagal pada file $($file.Name) (exit code: $($proc.ExitCode))."
        }
    }

    Write-Host 'Semua migrasi berhasil dijalankan.' -ForegroundColor Green
}
finally {
    if ($null -ne $prevMysqlPwd) {
        $env:MYSQL_PWD = $prevMysqlPwd
    } else {
        Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue
    }
}
