param([int]$DatabasePort = 3397, [int]$WebPort = 8096, [string]$MariaDbHome = '')
$ErrorActionPreference = 'Stop'
$projectRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$runtime = Join-Path $projectRoot 'storage\local-runtime'
$dataDirectory = Join-Path $projectRoot 'storage\database'
$marker = Join-Path $runtime 'initialized.json'
if (!$MariaDbHome -and (Test-Path -LiteralPath $marker)) { $MariaDbHome = (Get-Content -LiteralPath $marker -Raw | ConvertFrom-Json).databaseHome }
if (!$MariaDbHome) { $MariaDbHome = Join-Path (Split-Path $projectRoot) 'KRAI MC Site\tools\db\mariadb-11.4.5-winx64' }
$databaseExecutable = Join-Path $MariaDbHome 'bin\mysqld.exe'
$clientExecutable = Join-Path $MariaDbHome 'bin\mariadb.exe'
if (!(Test-Path -LiteralPath $databaseExecutable)) { throw 'Set -MariaDbHome to an unpacked official MariaDB Windows distribution.' }
foreach ($relativePath in @('storage\local-runtime','storage\database','storage\logs','storage\cache','storage\sessions','storage\mail','storage\rate-limits')) {
    New-Item -ItemType Directory -Path (Join-Path $projectRoot $relativePath) -Force | Out-Null
}
$environmentFile = Join-Path $projectRoot '.env'
$localConfig = Join-Path $runtime 'database-client.ini'
$marker = Join-Path $runtime 'initialized.json'
if ((Test-Path -LiteralPath $environmentFile) -and !(Select-String -LiteralPath $environmentFile -Pattern '^APP_ENV=local$' -Quiet)) { throw 'Refusing to replace an existing non-local .env.' }
if (!(Test-Path -LiteralPath $marker)) {
    if ((Get-ChildItem -LiteralPath $dataDirectory -Force | Measure-Object).Count -gt 0) { throw 'Refusing to initialize a non-empty database directory without the local marker.' }
    $rootPassword = [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()
    $appPassword = [Convert]::ToHexString([Security.Cryptography.RandomNumberGenerator]::GetBytes(32)).ToLowerInvariant()
    & (Join-Path $MariaDbHome 'bin\mariadb-install-db.exe') "--datadir=$dataDirectory" "--password=$rootPassword" "--port=$DatabasePort" --silent | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'MariaDB initialization failed.' }
    @"
[client]
host=127.0.0.1
port=$DatabasePort
user=root
password=$rootPassword
"@ | Set-Content -LiteralPath $localConfig -Encoding utf8
    @"
APP_ENV=local
APP_NAME="KRAI NETWORK"
APP_URL=http://127.0.0.1:$WebPort
APP_DEBUG=false
APP_TIMEZONE=Europe/Kyiv
SESSION_NAME=krai_atlas_session
REMEMBER_COOKIE_NAME=krai_atlas_remember
GOOGLE_ANALYTICS_ID=
DB_HOST=127.0.0.1
DB_PORT=$DatabasePort
DB_DATABASE=krai_atlas
DB_USERNAME=krai_atlas_local
DB_PASSWORD=$appPassword
ADMIN_ALLOWED_IPS=127.0.0.1,::1
DISCORD_CLIENT_ID=
DISCORD_CLIENT_SECRET=
DISCORD_REDIRECT_URI=http://127.0.0.1:$WebPort/auth/discord/callback
STEAM_WEB_API_KEY=
STEAM_REALM=http://127.0.0.1:$WebPort/
STEAM_RETURN_URL=http://127.0.0.1:$WebPort/auth/steam/callback
MAIL_TRANSPORT=file
MAIL_FROM_ADDRESS=noreply@krai.test
MAIL_FROM_NAME="KRAI Atlas local preview"
MAIL_HOST=
MAIL_USERNAME=
MAIL_PASSWORD=
SUPPORT_TICKETS_ENABLED=false
SUPPORT_TICKETS_INTEGRATION_ENABLED=false
PAYMENTS_WEBHOOK_SECRET=
MONITORING_INGEST_TOKEN=
MINECRAFT_ADDRESS=mc.krai.network
MINECRAFT_HOST=mc.krai.network
MINECRAFT_PORT=25565
MINECRAFT_VERSIONS=
"@ | Set-Content -LiteralPath $environmentFile -Encoding utf8
} else {
    $saved = Get-Content -LiteralPath $marker -Raw | ConvertFrom-Json
    $DatabasePort = [int]$saved.databasePort
}
$listener = Get-NetTCPConnection -LocalPort $DatabasePort -State Listen -ErrorAction SilentlyContinue
if ($listener) {
    $running = Get-CimInstance Win32_Process -Filter "ProcessId=$($listener[0].OwningProcess)"
    if (!$running.CommandLine -or !$running.CommandLine.Contains($dataDirectory)) { throw "Port $DatabasePort belongs to another process." }
    $listener[0].OwningProcess | Set-Content -LiteralPath (Join-Path $runtime 'database-process.id')
} else {
    $arguments = @('--no-defaults', ('--basedir="' + $MariaDbHome + '"'), ('--datadir="' + $dataDirectory + '"'), "--port=$DatabasePort", '--bind-address=127.0.0.1', '--skip-name-resolve', ('--pid-file="' + (Join-Path $runtime 'database.pid') + '"'), ('--log-error="' + (Join-Path $runtime 'database.log') + '"'))
    $process = Start-Process -FilePath $databaseExecutable -ArgumentList $arguments -WorkingDirectory $projectRoot -WindowStyle Hidden -PassThru
    $process.Id | Set-Content -LiteralPath (Join-Path $runtime 'database-process.id')
}
for ($attempt = 0; $attempt -lt 60; $attempt++) {
    & $clientExecutable "--defaults-extra-file=$localConfig" --execute='SELECT 1' 2>$null | Out-Null
    if ($LASTEXITCODE -eq 0) { break }
    Start-Sleep -Milliseconds 250
}
if ($LASTEXITCODE -ne 0) { throw 'Private local MariaDB did not become ready. See storage/local-runtime/database.log.' }
if (!(Test-Path -LiteralPath $marker)) {
    $sql = "CREATE DATABASE IF NOT EXISTS krai_atlas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS krai_atlas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'krai_atlas_local'@'127.0.0.1' IDENTIFIED BY '$appPassword'; GRANT ALL PRIVILEGES ON krai_atlas.* TO 'krai_atlas_local'@'127.0.0.1'; GRANT ALL PRIVILEGES ON krai_atlas_test.* TO 'krai_atlas_local'@'127.0.0.1';"
    $sql | & $clientExecutable "--defaults-extra-file=$localConfig"
    if ($LASTEXITCODE -ne 0) { throw 'Could not create the private local databases.' }
    Push-Location $projectRoot
    try {
        & php bin/install.php
        if ($LASTEXITCODE -ne 0) { throw 'Schema install failed.' }
        & php bin/migrate.php
        if ($LASTEXITCODE -ne 0) { throw 'Migrations failed.' }
        & php bin/seed.php
        if ($LASTEXITCODE -ne 0) { throw 'Seed failed.' }
        & php bin/seed-local.php
        if ($LASTEXITCODE -ne 0) { throw 'Local owner seed failed.' }
    } finally { Pop-Location }
    @{ databasePort=$DatabasePort; webPort=$WebPort; databaseHome=$MariaDbHome; initializedAt=[DateTime]::UtcNow.ToString('o') } | ConvertTo-Json | Set-Content -LiteralPath $marker -Encoding utf8
}
Write-Output "Private MariaDB is ready on 127.0.0.1:$DatabasePort. Local mail is written only to storage/mail."
