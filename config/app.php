<?php

declare(strict_types=1);

use Broken\Core\Env;

return [
    'app' => [
        'environment' => Env::get('APP_ENV', 'production'),
        'session_name' => Env::get('SESSION_NAME', 'krai_atlas_session'),
        'remember_cookie_name' => Env::get('REMEMBER_COOKIE_NAME', 'krai_atlas_remember'),
        'name' => Env::get('APP_NAME', 'KRAI NETWORK'),
        'url' => rtrim((string) Env::get('APP_URL', 'https://krai.network'), '/'),
        'debug' => Env::get('APP_DEBUG', false),
        'timezone' => Env::get('APP_TIMEZONE', 'Europe/Kyiv'),
    ],
    'analytics' => [
        // Measurement IDs are public; the environment value can override this default.
        'measurement_id' => Env::get('GOOGLE_ANALYTICS_ID', ''),
    ],
    'database' => [
        'host' => Env::get('DB_HOST', 'localhost'),
        'port' => Env::get('DB_PORT', 3306),
        'name' => Env::get('DB_DATABASE', ''),
        'user' => Env::get('DB_USERNAME', ''),
        'password' => Env::get('DB_PASSWORD', ''),
    ],
    'discord' => [
        'client_id' => Env::get('DISCORD_CLIENT_ID', ''),
        'client_secret' => Env::get('DISCORD_CLIENT_SECRET', ''),
        'redirect_uri' => Env::get('DISCORD_REDIRECT_URI', 'https://krai.network/auth/discord/callback'),
        'invite_url' => Env::get('DISCORD_INVITE_URL', 'https://dsc.gg/krainw'),
        'tickets_url' => Env::get('DISCORD_TICKETS_URL', 'https://dsc.gg/krainw'),
        'admin_ids' => Env::get('ADMIN_DISCORD_IDS', ''),
    ],
    'admin' => [
        'allowed_ips' => Env::get('ADMIN_ALLOWED_IPS', ''),
        'owner_discord_id' => Env::get('ADMIN_OWNER_DISCORD_ID', ''),
    ],
    'mail' => [
        'transport' => Env::get('MAIL_TRANSPORT', 'smtp'),
        'host' => Env::get('MAIL_HOST', ''),
        'port' => Env::get('MAIL_PORT', 587),
        'username' => Env::get('MAIL_USERNAME', ''),
        'password' => Env::get('MAIL_PASSWORD', ''),
        'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
        'from_address' => Env::get('MAIL_FROM_ADDRESS', ''),
        'from_name' => Env::get('MAIL_FROM_NAME', 'KRAI NETWORK'),
    ],
    'steam' => [
        'web_api_key' => Env::get('STEAM_WEB_API_KEY', ''),
        'realm' => rtrim((string) Env::get('STEAM_REALM', Env::get('APP_URL', 'https://krai.network')), '/') . '/',
        'return_url' => Env::get('STEAM_RETURN_URL', 'https://krai.network/auth/steam/callback'),
    ],
    'support' => [
        'tickets_enabled' => Env::get('SUPPORT_TICKETS_ENABLED', false),
        'integration' => [
            'enabled' => Env::get('TICKET_INTEGRATION_ENABLED', false),
            'bot_url' => rtrim((string) Env::get('TICKET_BOT_URL', ''), '/'),
            'secret' => (string) Env::get('TICKET_INTEGRATION_SECRET', ''),
            'timeout' => max(2, min(15, (int) Env::get('TICKET_INTEGRATION_TIMEOUT', 6))),
        ],
    ],
    'minecraft' => [
        'address' => Env::get('MINECRAFT_ADDRESS', 'mc.krai.network'),
        'host' => Env::get('MINECRAFT_HOST', 'mc.krai.network'),
        'port' => Env::get('MINECRAFT_PORT', 25565),
        'versions' => Env::get('MINECRAFT_VERSIONS', ''),
    ],
    'monitoring' => [
        'ingest_token' => Env::get('MONITORING_INGEST_TOKEN', ''),
        'stale_after' => Env::get('MONITORING_STALE_AFTER', 120),
    ],
    'payments' => [
        // HMAC secret for /api/payments/webhook (X-KRAI-Signature header).
        'webhook_secret' => Env::get('PAYMENTS_WEBHOOK_SECRET', ''),
    ],
    'content' => require BASE_PATH . '/config/content.php',
];
