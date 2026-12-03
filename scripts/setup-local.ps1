$ErrorActionPreference = 'Stop'
$circleRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $circleRoot
$circlePhp = if (Test-Path -LiteralPath 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { (Get-Command php -ErrorAction Stop).Source }
$circleTools = Join-Path $circleRoot 'storage\tools'
New-Item -ItemType Directory -Path $circleTools -Force | Out-Null
$circleComposer = Join-Path $circleTools 'composer.phar'
if (-not (Test-Path -LiteralPath $circleComposer)) {
    Write-Host 'Mengambil Composer dari sumber resminya...'
    Invoke-WebRequest -UseBasicParsing -Uri 'https://getcomposer.org/composer-stable.phar' -OutFile $circleComposer
    $circleExpectedHash = (Invoke-WebRequest -UseBasicParsing -Uri 'https://getcomposer.org/download/latest-stable/composer.phar.sha256').Content.Trim()
    if ((Get-FileHash -LiteralPath $circleComposer -Algorithm SHA256).Hash.ToLower() -ne $circleExpectedHash) { throw 'Checksum Composer tidak sesuai.' }
}
& $circlePhp $circleComposer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw 'Pemasangan dependensi PHP gagal.' }
if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
$circleConfig = Get-Content -LiteralPath '.env' -Raw
if ($circleConfig -match '(?m)^APP_KEY=\s*$') {
    & $circlePhp artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw 'Pembuatan kunci aplikasi gagal.' }
}
if ($circleConfig -match '(?m)^DB_CONNECTION=sqlite\s*$' -and -not (Test-Path -LiteralPath 'database\database.sqlite')) {
    New-Item -ItemType File -Path 'database\database.sqlite' | Out-Null
}
# Migrate menambahkan skema; tidak menghapus atau mengosongkan database yang sudah ada.
& $circlePhp artisan migrate --seed
if ($LASTEXITCODE -ne 0) { throw 'Persiapan database gagal.' }
if (-not (Test-Path -LiteralPath 'public\build\manifest.json')) {
    $circleNpm = (Get-Command npm.cmd -ErrorAction Stop).Source
    & $circleNpm ci
    if ($LASTEXITCODE -ne 0) { throw 'Pemasangan dependensi tampilan gagal.' }
    & $circleNpm run build
    if ($LASTEXITCODE -ne 0) { throw 'Pembuatan aset tampilan gagal.' }
}
Write-Host 'Persiapan selesai. Jalankan MULAI_CIRCLE.cmd, lalu buka http://127.0.0.1:8787.'
