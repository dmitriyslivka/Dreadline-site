-- 010: store — product categories and catalog extension, full order cycle
-- (items with snapshots, payments, fulfillment attempts). Legacy single-item
-- columns on orders stay in sync for the profile page and legacy admin.
CREATE TABLE IF NOT EXISTS store_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    description VARCHAR(500) NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY store_categories_slug_unique (slug),
    KEY store_categories_enabled_index (enabled, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE product_catalog
    ADD COLUMN category_id BIGINT UNSIGNED NULL AFTER product_key,
    ADD COLUMN game_id BIGINT UNSIGNED NULL AFTER category_id,
    ADD COLUMN server_id BIGINT UNSIGNED NULL AFTER game_id,
    ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active,
    ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER featured,
    ADD COLUMN fulfillment_type VARCHAR(24) NOT NULL DEFAULT 'manual' AFTER sort_order,
    ADD COLUMN fulfillment_payload TEXT NULL AFTER fulfillment_type,
    ADD COLUMN availability VARCHAR(24) NOT NULL DEFAULT 'available' AFTER fulfillment_payload,
    ADD COLUMN release_date DATE NULL AFTER availability,
    ADD COLUMN purchase_limit INT UNSIGNED NULL AFTER release_date,
    ADD KEY product_catalog_sort_index (is_active, sort_order),
    ADD KEY product_catalog_category_index (category_id),
    ADD CONSTRAINT product_catalog_category_fk FOREIGN KEY (category_id) REFERENCES store_categories (id) ON DELETE SET NULL,
    ADD CONSTRAINT product_catalog_game_fk FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE SET NULL,
    ADD CONSTRAINT product_catalog_server_fk FOREIGN KEY (server_id) REFERENCES game_servers (id) ON DELETE SET NULL;

ALTER TABLE orders
    ADD COLUMN subtotal DECIMAL(10,2) NULL AFTER amount,
    ADD COLUMN discount DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER subtotal,
    ADD COLUMN total DECIMAL(10,2) NULL AFTER discount,
    ADD COLUMN promo_code VARCHAR(40) NULL AFTER total,
    ADD COLUMN payment_status VARCHAR(24) NOT NULL DEFAULT 'unpaid' AFTER promo_code,
    ADD COLUMN fulfillment_status VARCHAR(24) NOT NULL DEFAULT 'none' AFTER payment_status,
    ADD COLUMN paid_at DATETIME NULL AFTER fulfillment_status,
    ADD COLUMN fulfilled_at DATETIME NULL AFTER paid_at,
    ADD COLUMN cancelled_at DATETIME NULL AFTER fulfilled_at,
    ADD KEY orders_payment_index (payment_status),
    ADD KEY orders_fulfillment_index (fulfillment_status);

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    product_key VARCHAR(80) NOT NULL,
    product_snapshot JSON NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY order_items_order_index (order_id),
    CONSTRAINT order_items_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    CONSTRAINT order_items_product_fk FOREIGN KEY (product_id) REFERENCES product_catalog (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(40) NOT NULL DEFAULT 'manual',
    provider_transaction_id VARCHAR(190) NULL,
    amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    currency CHAR(3) NOT NULL DEFAULT 'UAH',
    status VARCHAR(24) NOT NULL DEFAULT 'pending',
    payload_json JSON NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY payments_provider_tx_unique (provider, provider_transaction_id),
    KEY payments_order_index (order_id, status),
    CONSTRAINT payments_order_fk FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fulfillment_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_item_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'pending',
    attempt INT UNSIGNED NOT NULL DEFAULT 1,
    error VARCHAR(500) NULL,
    executed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY fulfillment_attempts_item_attempt_unique (order_item_id, attempt),
    CONSTRAINT fulfillment_attempts_item_fk FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
