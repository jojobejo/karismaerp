param(
    [string]$PhpBinary = 'C:\xampp\php\php.exe',
    [string]$LogDirectory = (Join-Path $env:LOCALAPPDATA 'KarismaERP\po-sync'),
    [switch]$Status
)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location -LiteralPath $projectRoot
try {
    New-Item -ItemType Directory -Path $LogDirectory -Force | Out-Null
    $workerScript = Join-Path $projectRoot 'scripts/po_sync_worker.php'
    $startInfo = New-Object System.Diagnostics.ProcessStartInfo
    $startInfo.FileName = $PhpBinary
    $startInfo.Arguments = '"' + $workerScript + '"'
    if ($Status) { $startInfo.Arguments += ' status' }
    $startInfo.WorkingDirectory = $projectRoot
    $startInfo.UseShellExecute = $false
    $startInfo.CreateNoWindow = $true
    $startInfo.RedirectStandardOutput = $true
    $startInfo.RedirectStandardError = $true
    $workerProcess = New-Object System.Diagnostics.Process
    $workerProcess.StartInfo = $startInfo
    [void]$workerProcess.Start()
    $workerOutputTask = $workerProcess.StandardOutput.ReadToEndAsync()
    $workerErrorTask = $workerProcess.StandardError.ReadToEndAsync()
    if (-not $workerProcess.WaitForExit(110000)) {
        # Hanya hentikan pohon proses yang baru dibuat runner ini.
        & taskkill.exe /PID $workerProcess.Id /T /F | Out-Null
        $resultCode = 124
        $workerOutput = '{"status":false,"job_state":"TIMEOUT","message":"Batas proses worker terlampaui; lease akan dipulihkan."}'
    } else {
        $resultCode = $workerProcess.ExitCode
        $workerOutput = $workerOutputTask.Result
        [void]$workerErrorTask.Result
    }
    $workerProcess.Dispose()
    try { $workerResult = $workerOutput | ConvertFrom-Json -ErrorAction Stop }
    catch {
        $workerResult = @{status=$false;job_state='ERROR';message='Output worker tidak valid; periksa log aplikasi.'}
        if ($resultCode -eq 0) { $resultCode = 1 }
    }
    if ($workerResult.status -eq $false -and $resultCode -eq 0) { $resultCode = 1 }
    $entry = [ordered]@{at=(Get-Date).ToUniversalTime().ToString('o');exit_code=$resultCode;result=$workerResult}
    $json = $entry | ConvertTo-Json -Depth 8 -Compress
    Add-Content -LiteralPath (Join-Path $LogDirectory ('po-sync-' + (Get-Date).ToString('yyyy-MM-dd') + '.jsonl')) -Value $json -Encoding utf8
    Write-Output $json
} finally {
    Pop-Location
}
exit $resultCode
