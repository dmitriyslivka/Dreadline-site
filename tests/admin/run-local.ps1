$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..\..'))
$names = @('DB_DATABASE','APP_ENV','APP_URL','MAIL_TRANSPORT','SESSION_NAME','REMEMBER_COOKIE_NAME','ATLAS_PLAYWRIGHT_MODULE')
$previous = @{}
foreach ($name in $names) { $previous[$name] = [Environment]::GetEnvironmentVariable($name,'Process') }
$testProcess = $null
Push-Location $projectRoot
try {
    & (Join-Path $projectRoot 'tests\backend\run-local.ps1')
    $env:DB_DATABASE='krai_atlas_test'; $env:APP_ENV='testing'; $env:APP_URL='http://127.0.0.1:8097'
    $env:MAIL_TRANSPORT='file'; $env:SESSION_NAME='krai_atlas_qa_session'; $env:REMEMBER_COOKIE_NAME='krai_atlas_qa_remember'
    & php tests/admin/prepare-local.php
    if ($LASTEXITCODE -ne 0) { throw 'Private QA setup failed.' }
    if (!$env:ATLAS_PLAYWRIGHT_MODULE) {
        $candidate = Get-Item -LiteralPath (Split-Path (Get-Command pwsh).Source)
        while ($candidate) {
            $modulePath = Join-Path $candidate.FullName 'node\node_modules\playwright'
            if (Test-Path -LiteralPath $modulePath) { $env:ATLAS_PLAYWRIGHT_MODULE=$modulePath; break }
            $candidate=$candidate.Parent
        }
    }
    if (Get-NetTCPConnection -LocalPort 8097 -State Listen -ErrorAction SilentlyContinue) { throw 'QA port8097 is already in use.' }
    $php = (Get-Command php).Source
    $args = @('-S','127.0.0.1:8097','-t',('"'+(Join-Path $projectRoot 'public')+'"'),('"'+(Join-Path $projectRoot 'tools\dev-router.php')+'"'))
    $testProcess=Start-Process -FilePath $php -ArgumentList $args -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $projectRoot 'storage\local-runtime\admin-qa.stdout.log') -RedirectStandardError (Join-Path $projectRoot 'storage\local-runtime\admin-qa.stderr.log')
    for ($attempt=0;$attempt -lt 30;$attempt++) { try { $null=Invoke-WebRequest 'http://127.0.0.1:8097/login' -TimeoutSec 2; break } catch { Start-Sleep -Milliseconds 200 } }
    & node tests/admin/cms.e2e.cjs
    if ($LASTEXITCODE -ne 0) { throw 'Authenticated CMS browser checks failed.' }
} finally {
    if ($testProcess -and !$testProcess.HasExited) {
        $running=Get-CimInstance Win32_Process -Filter "ProcessId=$($testProcess.Id)"
        if ($running.CommandLine.Contains($projectRoot) -and $running.CommandLine.Contains('127.0.0.1:8097')) { Stop-Process -Id $testProcess.Id }
    }
    Pop-Location
    foreach($name in $names) { [Environment]::SetEnvironmentVariable($name,$previous[$name],'Process') }
}
