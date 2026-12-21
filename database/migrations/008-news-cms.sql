-- 008: news CMS — categories, tags, revisions and the extended article
-- columns. The article keeps its uk/en paired columns (project convention);
-- body_* stores either a krai/doc/v1 JSON document or legacy plain text.
CREATE TABLE IF NOT EXISTS news_categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    description VARCHAR(500) NULL,
    icon_media_id BIGINT UNSIGNED NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY news_categories_slug_unique (slug),
    KEY news_categories_enabled_index (enabled, sort_order),
    CONSTRAINT news_categories_icon_fk FOREIGN KEY (icon_media_id) REFERENCES media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news_tags (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY news_tags_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS article_tag (
    article_id BIGINT UNSIGNED NOT NULL,
    tag_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (article_id, tag_id),
    KEY article_tag_tag_index (tag_id),
    CONSTRAINT article_tag_article_fk FOREIGN KEY (article_id) REFERENCES news_articles (id) ON DELETE CASCADE,
    CONSTRAINT article_tag_tag_fk FOREIGN KEY (tag_id) REFERENCES news_tags (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS article_revisions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    article_id BIGINT UNSIGNED NOT NULL,
    editor_id BIGINT UNSIGNED NULL,
    revision_number INT UNSIGNED NOT NULL,
    locale CHAR(2) NOT NULL DEFAULT 'uk',
    title VARCHAR(220) NOT NULL,
    content_json LONGTEXT NULL,
    excerpt VARCHAR(500) NULL,
    metadata_json JSON NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY article_revisions_unique (article_id, locale, revision_number),
    KEY article_revisions_article_index (article_id, created_at),
    CONSTRAINT article_revisions_article_fk FOREIGN KEY (article_id) REFERENCES news_articles (id) ON DELETE CASCADE,
    CONSTRAINT article_revisions_editor_fk FOREIGN KEY (editor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE news_articles
    ADD COLUMN author_id BIGINT UNSIGNED NULL AFTER id,
    ADD COLUMN subtitle_uk VARCHAR(220) NULL AFTER slug,
    ADD COLUMN subtitle_en VARCHAR(220) NULL AFTER subtitle_uk,
    ADD COLUMN status VARCHAR(24) NULL AFTER is_published,
    ADD COLUMN scheduled_at DATETIME NULL AFTER published_at,
    ADD COLUMN archived_at DATETIME NULL AFTER scheduled_at,
    ADD COLUMN featured TINYINT(1) NOT NULL DEFAULT 0 AFTER archived_at,
    ADD COLUMN pinned TINYINT(1) NOT NULL DEFAULT 0 AFTER featured,
    ADD COLUMN cover_media_id BIGINT UNSIGNED NULL AFTER cover_path,
    ADD COLUMN category_id BIGINT UNSIGNED NULL AFTER cover_media_id,
    ADD COLUMN seo_title_uk VARCHAR(220) NULL AFTER category_id,
    ADD COLUMN seo_title_en VARCHAR(220) NULL AFTER seo_title_uk,
    ADD COLUMN seo_description_uk VARCHAR(500) NULL AFTER seo_title_en,
    ADD COLUMN seo_description_en VARCHAR(500) NULL AFTER seo_description_uk,
    ADD COLUMN og_title_uk VARCHAR(220) NULL AFTER seo_description_en,
    ADD COLUMN og_title_en VARCHAR(220) NULL AFTER og_title_uk,
    ADD COLUMN og_description_uk VARCHAR(500) NULL AFTER og_title_en,
    ADD COLUMN og_description_en VARCHAR(500) NULL AFTER og_description_uk,
    ADD COLUMN og_image_media_id BIGINT UNSIGNED NULL AFTER og_description_en,
    ADD COLUMN canonical_url VARCHAR(255) NULL AFTER og_image_media_id,
    ADD COLUMN robots_index TINYINT(1) NOT NULL DEFAULT 1 AFTER canonical_url,
    ADD COLUMN robots_follow TINYINT(1) NOT NULL DEFAULT 1 AFTER robots_index,
    ADD COLUMN last_autosaved_at DATETIME NULL AFTER robots_follow,
    ADD KEY news_articles_status_index (status, published_at),
    ADD KEY news_articles_category_fk_index (category_id),
    ADD KEY news_articles_author_index (author_id),
    ADD CONSTRAINT news_articles_author_fk FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL,
    ADD CONSTRAINT news_articles_category_fk FOREIGN KEY (category_id) REFERENCES news_categories (id) ON DELETE SET NULL,
    ADD CONSTRAINT news_articles_cover_fk FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL,
    ADD CONSTRAINT news_articles_og_image_fk FOREIGN KEY (og_image_media_id) REFERENCES media (id) ON DELETE SET NULL;

-- Backfill the canonical status column from the legacy flag.
UPDATE news_articles SET status = CASE WHEN is_published = 1 THEN 'published' ELSE 'draft' END WHERE status IS NULL;
