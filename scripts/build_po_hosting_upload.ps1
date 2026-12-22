param([string]$OutputDirectory = (Join-Path $env:USERPROFILE 'Downloads'))
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$packageName = 'karismaerp-po-hosting-20261219'
$packageRoot = Join-Path $OutputDirectory $packageName
$zipPath = Join-Path $OutputDirectory ($packageName + '.zip')
if ((Test-Path -LiteralPath $packageRoot) -or (Test-Path -LiteralPath $zipPath)) {
    throw 'Paket dengan nama yang sama sudah ada. Pilih OutputDirectory lain agar paket lama tetap tersedia.'
}
$files = @(
    'application/config/routes.php', 'application/config/po_integration.php', 'application/config/po_sync_local.php',
    'application/controllers/api/C_Api.php', 'application/controllers/api/C_PoSync.php', 'application/controllers/logistik/C_Ics.php',
    'application/models/Api/M_Api.php', 'application/models/Api/M_PoSync.php', 'application/models/M_Logistik.php',
    'application/views/content/logistik/ics/icspo.php', 'application/views/content/logistik/ics/po_sync_history.php',
    'application/views/content/logistik/ics/po_sync_auto.php', 'application/views/partial/main/footer.php',
    'assets/js/po-auto-sync.js', 'scripts/migrate_po_sync_audit.php', 'scripts/migrate_po_sync_table_prefix.php',
    'scripts/po_sync_test_suite.php', 'scripts/po_hosting_test_suite.php', 'scripts/check_po_api.php',
    'db/migrations/20261219_po_sync_audit.sql', 'db/migrations/20261219_po_sync_table_prefix.sql',
    'db/migrations/20261222_po_integration_complete.sql', 'db/migrations/20261222_po_integration_verify.sql',
    'docs/development/po-auto-sync-hosting-20261219.md', 'docs/database/po-auto-sync-hosting-20261219.md',
    'docs/penggunaan/upload-po-hosting-20261219.md', 'docs/database/po-sync-done-20261219.md',
    'docs/database/po-sync-prefix-tbpo-20261219.md',
    'docs/development/po-endpoint-purchase-orders-20261222.md',
    'docs/database/po-endpoint-purchase-orders-20261222.md',
    'docs/penggunaan/po-endpoint-purchase-orders-20261222.md',
    'docs/database/po-integration-complete-20261222.md',
    'docs/development/po-integration-sql-migration-20261222.md',
    'docs/penggunaan/migrasi-integrasi-po-20261222.md'
)
foreach ($file in $files) {
    if (!(Test-Path -LiteralPath (Join-Path $projectRoot $file) -PathType Leaf)) { throw "File tidak ditemukan: $file" }
}
$uploadRoot = Join-Path $packageRoot 'upload'
New-Item -ItemType Directory -Path $uploadRoot -Force | Out-Null
foreach ($file in $files) {
    $target = Join-Path $uploadRoot $file
    New-Item -ItemType Directory -Path (Split-Path -Parent $target) -Force | Out-Null
    Copy-Item -LiteralPath (Join-Path $projectRoot $file) -Destination $target
}
# Konfigurasi paket ditujukan ke hosting; konfigurasi kerja lokal tidak diubah.
$hostingConfig = Join-Path $uploadRoot 'application/config/po_sync_local.php'
$content = [System.IO.File]::ReadAllText($hostingConfig)
$content = $content -replace '\?>\s*$', ''
$content += @'

// Konfigurasi pemasangan ERP hosting.
$config['po_source_url'] = 'https://kiupodev.karismaerp.com/api/v1/purchase-orders';
$config['po_auto_sync'] = true;
'@
[System.IO.File]::WriteAllText($hostingConfig, $content, (New-Object System.Text.UTF8Encoding($false)))
Copy-Item -LiteralPath (Join-Path $projectRoot 'docs/penggunaan/upload-po-hosting-20261219.md') -Destination (Join-Path $packageRoot 'README.md')
$manifest = foreach ($file in $files) {
    $item = Get-Item -LiteralPath (Join-Path $uploadRoot $file)
    [pscustomobject]@{ Path = 'upload/' + $file; Bytes = $item.Length; SHA256 = (Get-FileHash -LiteralPath $item.FullName -Algorithm SHA256).Hash }
}
$manifest | Export-Csv -LiteralPath (Join-Path $packageRoot 'MANIFEST.csv') -NoTypeInformation -Encoding UTF8
Compress-Archive -Path (Join-Path $packageRoot '*') -DestinationPath $zipPath
Write-Output ('Paket: ' + $zipPath)
Write-Output ('File upload: ' + $files.Count)
