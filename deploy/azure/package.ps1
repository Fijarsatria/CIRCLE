# Run after npm run build. Stage production code only. Do not package user data or local .env.
param([Parameter(Mandatory)][string]$Vendor, [Parameter(Mandatory)][string]$OutputZip)
$ErrorActionPreference='Stop'
$project = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$stage = Join-Path ([IO.Path]::GetTempPath()) ('circle-release-'+[guid]::NewGuid())
New-Item -ItemType Directory -Path "$stage/app/bootstrap/cache","$stage/app/database/seeders","$stage/files" | Out-Null
foreach ($sub in @('app','config','database/migrations','resources/views','routes','public')) {
  robocopy "$project/$sub" "$stage/app/$sub" /E /XJ /NFL /NDL /NJH /NJS /R:1 /W:1 /XF hot | Out-Null
  if ($LASTEXITCODE -gt 7) { throw "Cannot stage $sub" }
}
if (!(Test-Path "$Vendor/autoload.php") -or (Test-Path "$Vendor/phpunit")) { throw "Use composer install --no-dev in a separate staging directory" }
Copy-Item -LiteralPath "$project/bootstrap/app.php","$project/bootstrap/providers.php" -Destination "$stage/app/bootstrap"
Copy-Item -LiteralPath "$project/database/seeders/BandungSeeder.php","$project/database/seeders/bandung.json" -Destination "$stage/app/database/seeders"
Copy-Item -LiteralPath "$project/artisan","$project/composer.json" -Destination "$stage/app"
# Vendor contains production dependencies only. The first line blocks direct web requests during startup.
tar.exe -czf "$stage/site.tgz" -C "$stage/app" . -C (Split-Path -Parent (Resolve-Path $Vendor).Path) vendor
if($LASTEXITCODE){throw 'Could not archive application'}
$bin=[IO.File]::Create("$stage/files/release.php")
try {
  $bin.Write([Text.Encoding]::ASCII.GetBytes("<?php http_response_code(404); exit; __halt_compiler();`n"))
  $inputFile=[IO.File]::OpenRead("$stage/site.tgz")
  try { $inputFile.CopyTo($bin) } finally { $inputFile.Dispose() }
} finally { $bin.Dispose() }
[IO.File]::WriteAllText("$stage/files/boot.sh",[IO.File]::ReadAllText("$PSScriptRoot/boot.sh").Replace("`r`n","`n"))
[IO.Compression.ZipFile]::CreateFromDirectory("$stage/files",$OutputZip)
Get-Item -LiteralPath $OutputZip | Select-Object Name,Length
