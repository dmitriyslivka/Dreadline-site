param([int]$WebPort = 8096, [string]$MariaDbHome = '')
$ErrorActionPreference = 'Stop'
& (Join-Path $PSScriptRoot 'bin\setup-local.ps1') -WebPort $WebPort -MariaDbHome $MariaDbHome
$runtime = Join-Path $PSScriptRoot 'storage\local-runtime'
$saved = Get-Content -LiteralPath (Join-Path $runtime 'initialized.json') -Raw | ConvertFrom-Json
$WebPort = [int]$saved.webPort
$listener = Get-NetTCPConnection -LocalPort $WebPort -State Listen -ErrorAction SilentlyContinue
if ($listener) {
    $running = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener[0].OwningProcess)"
    if (!$running.CommandLine -or !$running.CommandLine.Contains($PSScriptRoot)) { throw "Port $WebPort belongs to another process." }
    $listener[0].OwningProcess | Set-Content -LiteralPath (Join-Path $runtime 'web-process.id')
} else {
    $phpExecutable = (Get-Command php -ErrorAction Stop).Source
    $arguments = @('-S', "127.0.0.1:$WebPort", '-t', ('"' + (Join-Path $PSScriptRoot 'public') + '"'), ('"' + (Join-Path $PSScriptRoot 'tools\dev-router.php') + '"'))
    $process = Start-Process -FilePath $phpExecutable -ArgumentList $arguments -WorkingDirectory $PSScriptRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $runtime 'web.stdout.log') -RedirectStandardError (Join-Path $runtime 'web.stderr.log')
    $process.Id | Set-Content -LiteralPath (Join-Path $runtime 'web-process.id')
}
Write-Output "Local preview: http://127.0.0.1:$WebPort"
