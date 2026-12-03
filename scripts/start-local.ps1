$ErrorActionPreference = 'Stop'
$circleRoot = Split-Path -Parent $PSScriptRoot
Set-Location -LiteralPath $circleRoot
$circlePhp = if (Test-Path -LiteralPath 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { (Get-Command php -ErrorAction Stop).Source }
if (-not (Test-Path -LiteralPath (Join-Path $circleRoot 'vendor\autoload.php'))) {
    throw 'Dependensi belum tersedia. Jalankan SIAPKAN_CIRCLE.cmd dahulu.'
}
if (-not (Test-Path -LiteralPath (Join-Path $circleRoot '.env'))) {
    throw 'Konfigurasi belum tersedia. Jalankan SIAPKAN_CIRCLE.cmd dahulu.'
}
Write-Host 'CIRCLE lokal: http://127.0.0.1:8787'
Write-Host 'Biarkan jendela ini terbuka. Gunakan Ctrl+C untuk menghentikan.'
& $circlePhp artisan serve --host=127.0.0.1 --port=8787
if ($LASTEXITCODE -ne 0) { throw 'Layanan belum berhasil berjalan. Periksa pesan di atas.' }
