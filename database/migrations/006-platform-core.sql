-- 006: platform core — structured audit columns, media library table,
-- internal user notes. Media is created first so later migrations can
-- reference media rows with foreign keys.
ALTER TABLE audit_logs
    ADD COLUMN entity_type VARCHAR(64) NULL AFTER ip_address,
    ADD COLUMN entity_id BIGINT UNSIGNED NULL AFTER entity_type,
    ADD KEY audit_entity_index (entity_type, entity_id);

CREATE TABLE IF NOT EXISTS media (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    size INT UNSIGNED NOT NULL DEFAULT 0,
    width INT UNSIGNED NULL,
    height INT UNSIGNED NULL,
    storage_path VARCHAR(255) NOT NULL,
    alt_text VARCHAR(300) NOT NULL DEFAULT '',
    title VARCHAR(200) NOT NULL DEFAULT '',
    uploaded_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY media_filename_unique (filename),
    KEY media_uploaded_index (uploaded_by),
    CONSTRAINT media_uploaded_fk FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_notes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED NULL,
    note VARCHAR(2000) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY user_notes_user_index (user_id, created_at),
    CONSTRAINT user_notes_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT user_notes_author_fk FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
