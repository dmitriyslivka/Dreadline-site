# KRAI Atlas local preview

Atlas is an isolated source copy. The original `KRAI MC Site` directory and its database are preserved.

## Start on Windows

Requires PowerShell 7 and PHP 8.2+ with PDO MySQL, mbstring, OpenSSL and cURL, and an unpacked official MariaDB Windows distribution.

```powershell
.\Start-Local.ps1
# If MariaDB is in another location:
.\Start-Local.ps1 -MariaDbHome 'C:\Tools\mariadb-11.4.5-winx64'
```

The default binary path is the existing sibling `KRAI MC Site\tools\db\mariadb-11.4.5-winx64`. Only its executables are used. All new database files are under this copy's `storage/database`; the original datadir is never opened. There is no Windows service installation.

Open **http://127.0.0.1:8096**. MariaDB listens only on **127.0.0.1:3397**. First startup generates local random credentials in `.env` and private `storage/local-runtime/database-client.ini`, installs migrations and seeds public source content. Subsequent runs reuse the private database. A conflicting port owned by another process is rejected.

Stop this copy's background processes with `.\Stop-Local.ps1`. Data and local messages are kept.

## Local administrator

Open **http://127.0.0.1:8096/login?next=%2Fadmin**. The real local owner credentials are generated in **storage/local-runtime/admin-credentials.json**. Read that private file locally; no password is committed or included in an archive. The account exists only in the isolated `krai_atlas` database, with admin IP access limited to loopback. Production configuration cannot run `bin/seed-local.php`.

The existing RC1 article is imported from resources/content. Its verified publication time is 2026-11-02 04:42:47 Europe/Kyiv. No fabricated vacancies, players, ping or revenue are seeded.

## Local account testing

Registration, email verification, sign-in, logout and password recovery use the real local backend. `MAIL_TRANSPORT=file` saves verification/recovery messages as `.eml` under **storage/mail**; open the newest message locally and follow its loopback URL. No email is sent. This transport is accepted only for `APP_ENV=local` or `testing` with a loopback `APP_URL`. It is rejected on production URLs.

No production account, live server statistics, payment events, OAuth credentials or support integration tokens are imported. Real SMTP, Discord/Steam OAuth, payments and Minecraft monitoring must be configured and checked independently before publication. Server versions and release descriptions are content; only a fresh, authenticated monitoring snapshot may supply live numbers.

## Backend verification

```powershell
.\tests\backend\run-local.ps1
# Equivalent npm entry point on Windows (PowerShell 7 / pwsh required):
npm run test:backend
```

This creates fixtures in the separate **krai_atlas_test** database and runs the existing backend suite plus runtime regression checks. It does not create sample players or orders in the preview database. Test fixtures use the reserved `example.test` domain.

The runner refuses to execute unless `APP_ENV=testing`, the database is exactly `krai_atlas_test`, and its host is loopback. The same guard runs before schema/seed setup. Calling `php tests/backend/run.php` directly with the normal preview `.env` exits with code 2 before running fixtures. On other platforms, explicitly prepare a local test database and set these testing environment values before invoking PHP.

After editing public server/project source content, refresh this local preview with `php bin/seed.php --sync-public-content`. This explicit option refreshes public descriptions, versions and release states only in a local/testing environment; the normal seeder preserves existing admin changes.

## Authenticated admin verification

Run `npm run test:admin`. This uses the separate `krai_atlas_test` database and a temporary loopback web server on port8097, then stops that QA server. It exercises real sign-in, news save/publish, pages, vacancy publish/close and candidate review, plus mobile navigation. Requires an existing Playwright package and installed Chromium/Edge/Chrome; no browsers are downloaded. The runner discovers the installed Codex Playwright bundle, or accepts `ATLAS_PLAYWRIGHT_MODULE`. Private QA credentials/logs stay in storage/local-runtime. Screenshots and JSON proof go to the external directory specified with `ATLAS_QA_OUTPUT`.

## Production preparation

Keep `.env`, `storage/database`, `storage/local-runtime`, `storage/mail`, sessions, cache and logs private and out of deployable archives. Point the web root to `public/`. Configure a separate production database, SMTP, integration credentials and a real monitoring ingest secret using `.env.example`. The PHP built-in server and the bundled local start scripts are for loopback development.
