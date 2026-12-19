$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location -LiteralPath $projectRoot
try {
    & 'C:\xampp\php\php.exe' 'index.php' 'po-sync/run'
    $resultCode = $LASTEXITCODE
} finally {
    Pop-Location
}
exit $resultCode
