-- 007: games and game servers — the single backend source of truth for the
-- network. server_catalog stays untouched but deprecated; public pages stop
-- reading config/content.php after the seed migrates its data here.
CREATE TABLE IF NOT EXISTS games (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    short_name VARCHAR(24) NULL,
    description_uk VARCHAR(500) NULL,
    description_en VARCHAR(500) NULL,
    icon_media_id BIGINT UNSIGNED NULL,
    cover_media_id BIGINT UNSIGNED NULL,
    sort_order INT NOT NULL DEFAULT 0,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY games_slug_unique (slug),
    KEY games_enabled_sort_index (enabled, sort_order),
    CONSTRAINT games_icon_fk FOREIGN KEY (icon_media_id) REFERENCES media (id) ON DELETE SET NULL,
    CONSTRAINT games_cover_fk FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS game_servers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    game_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    internal_name VARCHAR(120) NULL,
    short_description_uk VARCHAR(500) NULL,
    short_description_en VARCHAR(500) NULL,
    full_description_uk TEXT NULL,
    full_description_en TEXT NULL,
    host VARCHAR(255) NULL,
    port SMALLINT UNSIGNED NULL,
    query_port SMALLINT UNSIGNED NULL,
    connection_string VARCHAR(255) NULL,
    version VARCHAR(64) NULL,
    game_mode VARCHAR(80) NULL,
    region VARCHAR(64) NULL DEFAULT 'Україна',
    language VARCHAR(32) NOT NULL DEFAULT 'uk',
    max_players INT UNSIGNED NULL,
    image_path VARCHAR(255) NULL,
    icon_media_id BIGINT UNSIGNED NULL,
    cover_media_id BIGINT UNSIGNED NULL,
    visible TINYINT(1) NOT NULL DEFAULT 1,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    maintenance_mode TINYINT(1) NOT NULL DEFAULT 0,
    release_status VARCHAR(24) NOT NULL DEFAULT 'development',
    release_date DATE NULL,
    metadata_json JSON NULL,
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY game_servers_slug_unique (slug),
    KEY game_servers_status_index (release_status, visible),
    KEY game_servers_game_index (game_id),
    KEY game_servers_sort_index (visible, sort_order),
    CONSTRAINT game_servers_game_fk FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE RESTRICT,
    CONSTRAINT game_servers_icon_fk FOREIGN KEY (icon_media_id) REFERENCES media (id) ON DELETE SET NULL,
    CONSTRAINT game_servers_cover_fk FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Live monitoring state is kept separate from admin configuration: one row
-- per server, updated by the ingest endpoint. History stays in
-- server_status_snapshots.
CREATE TABLE IF NOT EXISTS server_monitoring (
    server_id BIGINT UNSIGNED NOT NULL,
    online TINYINT(1) NOT NULL DEFAULT 0,
    current_players INT UNSIGNED NOT NULL DEFAULT 0,
    max_players INT UNSIGNED NOT NULL DEFAULT 0,
    ping INT UNSIGNED NULL,
    current_map VARCHAR(120) NULL,
    queried_at DATETIME NULL,
    failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_online_at DATETIME NULL,
    last_error VARCHAR(500) NULL,
    last_payload_json JSON NULL,
    PRIMARY KEY (server_id),
    CONSTRAINT server_monitoring_server_fk FOREIGN KEY (server_id) REFERENCES game_servers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
