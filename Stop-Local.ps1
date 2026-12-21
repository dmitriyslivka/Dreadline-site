$ErrorActionPreference = 'Stop'
$runtime = Join-Path $PSScriptRoot 'storage\local-runtime'
foreach ($name in @('web-process.id','database-process.id')) {
    $file = Join-Path $runtime $name
    if (!(Test-Path -LiteralPath $file)) { continue }
    $processId = [int](Get-Content -LiteralPath $file -Raw).Trim()
    $running = Get-CimInstance Win32_Process -Filter "ProcessId=$processId" -ErrorAction SilentlyContinue
    if ($running -and $running.CommandLine -and $running.CommandLine.Contains($PSScriptRoot)) {
        if ($name -eq 'database-process.id') {
            $saved = Get-Content -LiteralPath (Join-Path $runtime 'initialized.json') -Raw | ConvertFrom-Json
            & (Join-Path $saved.databaseHome 'bin\mariadb.exe') ('--defaults-extra-file=' + (Join-Path $runtime 'database-client.ini')) --execute=SHUTDOWN
            if ($LASTEXITCODE -ne 0) { throw 'Could not shut down the local database gracefully.' }
        } else { Stop-Process -Id $processId -ErrorAction Stop }
    }
}
Write-Output 'Processes belonging to this local copy have been stopped. Database and mail files are preserved.'
