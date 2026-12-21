$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..\..'))
$names = @('DB_DATABASE','APP_ENV','APP_URL','MAIL_TRANSPORT')
$previous = @{}
foreach ($name in $names) { $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process') }
try {
    $env:DB_DATABASE = 'krai_atlas_test'
    $env:APP_ENV = 'testing'
    $env:APP_URL = 'http://127.0.0.1:8096'
    $env:MAIL_TRANSPORT = 'file'
    Push-Location $projectRoot
    foreach ($script in @('tests/backend/assert-safe-target.php','bin/install.php','bin/migrate.php','bin/seed.php','tests/backend/prepare-local.php','tests/backend/run.php')) {
        & php $script
        if ($LASTEXITCODE -ne 0) { throw "Failed: $script" }
    }
} finally {
    Pop-Location
    foreach ($name in $names) { [Environment]::SetEnvironmentVariable($name, $previous[$name], 'Process') }
}
