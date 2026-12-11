$ErrorActionPreference = 'Stop'
$previewDirectory = Join-Path $env:LOCALAPPDATA 'Kolabriva\Preview'
$configPath = Join-Path $previewDirectory 'config.json'
$project = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$public = Join-Path $project 'server\public'
$router = Join-Path $project 'server\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
$origin = 'http://127.0.0.1:8765'

function Start-PreviewMatcher {
    if (!$config.matcherDistro) { return $false }
    $wsl = (Get-Command wsl.exe -ErrorAction Stop).Source
    $helper = Join-Path $PSScriptRoot 'matcher.py'
    $linuxPath = & $wsl --distribution $config.matcherDistro --exec /usr/bin/wslpath -a $helper
    if ($LASTEXITCODE -ne 0 -or !$linuxPath) { return $false }
    $check = @('--distribution', $config.matcherDistro, '--exec', '/usr/bin/python3', $linuxPath.Trim(), 'check')
    & $wsl @check | Out-Null
    if ($LASTEXITCODE -eq 0) { return $true }
    if ($LASTEXITCODE -ne 3) { return $false }
    $start = @('--distribution', $config.matcherDistro, '--exec', '/usr/bin/python3', $linuxPath.Trim(), 'start') |
        ForEach-Object { if ($_ -match '\s') { '"{0}"' -f $_ } else { $_ } }
    $process = Start-Process -FilePath $wsl -ArgumentList $start -WindowStyle Hidden -PassThru
    for ($attempt = 0; $attempt -lt 8; $attempt++) {
        Start-Sleep -Milliseconds 400
        & $wsl @check | Out-Null
        if ($LASTEXITCODE -eq 0) { return $true }
        if ($process.HasExited) { return $false }
    }
    return $false
}

if (-not (Test-Path -LiteralPath $configPath -PathType Leaf)) {
    throw "Konfigurasi pratinjau komputer ini belum tersedia di $configPath. Lihat bagian Laragon pada README."
}
$config = Get-Content -LiteralPath $configPath -Raw | ConvertFrom-Json
$clusterVersion = Join-Path $config.postgresData 'PG_VERSION'
foreach ($file in @($config.postgresControl, $clusterVersion, $config.php, $config.phpIni, $config.caBundle, $router)) {
    if (-not (Test-Path -LiteralPath $file -PathType Leaf)) {
        throw "Berkas untuk pratinjau tidak ditemukan di $file."
    }
}
$databasePort = [int]$config.postgresPort
if ($databasePort -lt 1 -or $databasePort -gt 65535) {
    throw 'Port PostgreSQL di config.json tidak valid.'
}

& $config.postgresControl status -D $config.postgresData | Out-Null
$databaseStatus = $LASTEXITCODE
if ($databaseStatus -eq 3) {
    $postgresLog = Join-Path $previewDirectory 'postgres.log'
    $startArguments = @('start', '-D', ('"{0}"' -f $config.postgresData), '-w', '-t', '60',
        '-l', ('"{0}"' -f $postgresLog), '-o', ('"-h 127.0.0.1 -p {0}"' -f $databasePort))
    $controller = Start-Process -FilePath $config.postgresControl -ArgumentList $startArguments -WindowStyle Hidden -PassThru
    if (-not $controller.WaitForExit(75000) -or $controller.ExitCode -ne 0) {
        throw "PostgreSQL gagal dimulai. Periksa $postgresLog."
    }
} elseif ($databaseStatus -ne 0) {
    throw 'pg_ctl tidak dapat memeriksa klaster PostgreSQL yang dikonfigurasi.'
}
$pidFile = Get-Content -LiteralPath (Join-Path $config.postgresData 'postmaster.pid') -TotalCount 4
if ([int]$pidFile[3] -ne $databasePort) {
    throw 'Port klaster yang sedang berjalan berbeda dari port pratinjau.'
}

& (Join-Path $project 'infra\mailpit\start-local.ps1')
$active = [Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners()
$listener = $active | Where-Object { $_.Port -eq 8765 } | Select-Object -First 1
if (-not $listener) {
    $arguments = @(
        '-c', ('"{0}"' -f $config.phpIni),
        '-d', ('"curl.cainfo={0}"' -f $config.caBundle),
        '-d', ('"openssl.cafile={0}"' -f $config.caBundle),
        '-d', 'opcache.enable_cli=0',
        '-d', 'display_errors=0',
        '-d', 'max_execution_time=120',
        '-S', '127.0.0.1:8765',
        ('"{0}"' -f $router)
    )
    $phpProcess = Start-Process -FilePath $config.php -ArgumentList $arguments -WorkingDirectory $public -WindowStyle Hidden -PassThru
} elseif (-not [Net.IPAddress]::IsLoopback($listener.Address)) {
    throw 'Port 8765 sudah dipakai oleh layanan yang terbuka di luar loopback.'
}

for ($attempt = 0; $attempt -lt 8; $attempt++) {
    if ($phpProcess -and $phpProcess.HasExited) {
        throw 'PHP berhenti sebelum pratinjau siap.'
    }
    try {
        $health = Invoke-RestMethod -Uri "$origin/api/ready" -TimeoutSec 8
        if ($health.ready -eq $true) {
            Write-Output "Pratinjau Kolabriva tersedia di $origin."
            try { $matcherReady = Start-PreviewMatcher } catch { $matcherReady = $false }
            if ($matcherReady) {
                Write-Output 'Pencocokan Laravel Rust siap di 127.0.0.1:8781.'
            } else {
                Write-Warning 'Layanan Rust belum siap. Kolabriva dapat mencocokkan kandidat melalui PHP.'
            }
            return
        }
    } catch {
        if ($attempt -eq 7) {
            throw 'Pratinjau belum siap. Periksa server/.env, PostgreSQL, dan respons /api/ready pada port 8765.'
        }
    }
    Start-Sleep -Milliseconds 350
}
throw 'Layanan pada port 8765 tidak menyatakan Kolabriva siap.'
