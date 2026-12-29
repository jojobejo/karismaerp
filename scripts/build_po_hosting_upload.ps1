param(
    [string]$OutputDirectory = (Join-Path $env:USERPROFILE 'Downloads'),
    [string]$DigitalPoRoot = (Join-Path (Split-Path -Parent (Split-Path -Parent $PSScriptRoot)) 'kiupobaru'),
    [string]$PythonBinary = 'python'
)
$ErrorActionPreference = 'Stop'
# Builder lama dialihkan ke paket dua aplikasi agar worker/inbox dan prasyarat tidak tertinggal.
# Konfigurasi lokal/rahasia tidak pernah disalin ke paket.
$erpRoot = Split-Path -Parent $PSScriptRoot
$builder = Join-Path $DigitalPoRoot 'scripts/build_po_production_bundle.py'
if (!(Test-Path -LiteralPath $builder -PathType Leaf)) {
    throw 'Builder Digital PO tidak ditemukan. Isi -DigitalPoRoot dengan checkout Digital PO terbaru.'
}
$destination = Join-Path $OutputDirectory ('po-sync-production-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
& $PythonBinary $builder --erp-root $erpRoot --output $destination
if ($LASTEXITCODE -ne 0) { throw 'Pembuatan paket gagal; periksa output builder.' }
