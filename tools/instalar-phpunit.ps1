$ErrorActionPreference='Stop'
$project=Split-Path -Parent $PSScriptRoot
$destination=Join-Path $project '.tools/phpunit'
New-Item -ItemType Directory -Path $destination -Force | Out-Null
$phar=Join-Path $destination 'phpunit.phar'
$manifest=Join-Path $destination 'phpunit.cdx.xml'
Invoke-WebRequest 'https://phar.phpunit.de/phpunit-9.6.38.phar' -OutFile $phar
Invoke-WebRequest 'https://phar.phpunit.de/phpunit-9.6.38.phar.cdx.xml' -OutFile $manifest
$hash=(Get-FileHash -LiteralPath $phar -Algorithm SHA512).Hash.ToLower()
if((Get-Content -LiteralPath $manifest -Raw) -notmatch $hash){throw 'PHAR no coincide con el SBOM oficial; no ejecutarlo.'}
Write-Output 'PHPUnit descargado y hash verificado.'
