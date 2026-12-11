$ErrorActionPreference = 'Stop'

$version = 'v1.34.1'
$archiveHash = '6a562cb4d37d5806fa024e0614de7513e0b132934d47bd9b249bed1ff31eced3'
$dataDirectory = Join-Path $env:LOCALAPPDATA 'Kolabriva\Mailpit'
$binaryDirectory = Join-Path $dataDirectory $version
$binary = Join-Path $binaryDirectory 'mailpit.exe'
$inbox = 'http://127.0.0.1:8025'

if (-not (Test-Path -LiteralPath $binary)) {
    New-Item -Path $binaryDirectory -ItemType Directory -Force | Out-Null
    $archive = Join-Path $binaryDirectory 'mailpit-windows-amd64.zip'
    $release = "https://github.com/axllent/mailpit/releases/download/$version/mailpit-windows-amd64.zip"
    Invoke-WebRequest -Uri $release -UseBasicParsing -OutFile $archive
    if ((Get-FileHash -LiteralPath $archive -Algorithm SHA256).Hash -ne $archiveHash) {
        throw 'Berkas unduhan Mailpit gagal pada pemeriksaan SHA-256.'
    }
    Expand-Archive -LiteralPath $archive -DestinationPath $binaryDirectory -Force
}

$running = Get-Process -Name mailpit -ErrorAction SilentlyContinue |
    Where-Object { $_.Path -eq $binary } | Select-Object -First 1
if ($running) {
    Invoke-WebRequest -UseBasicParsing -Uri "$inbox/readyz" -TimeoutSec 5 | Out-Null
    Write-Output "Kotak masuk Kolabriva tersedia di $inbox."
    return
}

$arguments = @(
    '--listen', '127.0.0.1:8025',
    '--smtp', '127.0.0.1:1025',
    '--database', 'inbox.db',
    '--label', 'Kolabriva',
    '--max', '300',
    '--max-age', '7d',
    '--disable-version-check',
    '--smtp-disable-rdns'
)
$process = Start-Process -FilePath $binary -ArgumentList $arguments -WorkingDirectory $dataDirectory -WindowStyle Hidden -PassThru
for ($attempt = 0; $attempt -lt 15; $attempt++) {
    if ($process.HasExited) {
        throw 'Mailpit berhenti saat dijalankan. Periksa ketersediaan port 1025 dan 8025.'
    }
    try {
        Invoke-WebRequest -UseBasicParsing -Uri "$inbox/readyz" -TimeoutSec 2 | Out-Null
        Write-Output "Kotak masuk Kolabriva tersedia di $inbox."
        return
    } catch {
        Start-Sleep -Milliseconds 300
    }
}
throw 'Mailpit belum siap menerima pesan.'
