-- 011: site pages — SEO/meta management for fixed public pages plus optional
-- block-document content for custom pages rendered at /pages/{slug}.
CREATE TABLE IF NOT EXISTS site_pages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(120) NOT NULL,
    title_uk VARCHAR(220) NULL,
    title_en VARCHAR(220) NULL,
    description_uk VARCHAR(500) NULL,
    description_en VARCHAR(500) NULL,
    content_json LONGTEXT NULL,
    content_json_en LONGTEXT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'published',
    seo_title_uk VARCHAR(220) NULL,
    seo_title_en VARCHAR(220) NULL,
    seo_description_uk VARCHAR(500) NULL,
    seo_description_en VARCHAR(500) NULL,
    og_image_media_id BIGINT UNSIGNED NULL,
    robots_index TINYINT(1) NOT NULL DEFAULT 1,
    robots_follow TINYINT(1) NOT NULL DEFAULT 1,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY site_pages_slug_unique (slug),
    KEY site_pages_status_index (status, sort_order),
    CONSTRAINT site_pages_og_image_fk FOREIGN KEY (og_image_media_id) REFERENCES media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
