<?php

declare(strict_types=1);

use Broken\Core\Database;
use Broken\Core\MinecraftStatus;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$status = MinecraftStatus::check(true);
if (Database::available()) {
    Database::execute(
        'INSERT INTO server_status_snapshots (server_key, is_online, players_online, players_max, latency_ms, checked_at) VALUES (:server_key, :online, :players, :max, :latency, NOW())',
        ['server_key' => 'minecraft-anarchy-plus', 'online' => $status['online'] ? 1 : 0, 'players' => $status['players'], 'max' => $status['max'], 'latency' => $status['latency']],
    );
}

echo json_encode($status, JSON_UNESCAPED_SLASHES) . PHP_EOL;
