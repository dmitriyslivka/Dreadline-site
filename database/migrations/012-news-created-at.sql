-- 012: news_articles.created_at — the CMS list, filters and sorting expect a
-- creation timestamp separate from updated_at. Legacy rows backfill from
-- updated_at.
ALTER TABLE news_articles
    ADD COLUMN created_at DATETIME NULL AFTER author_name,
    ADD KEY news_articles_created_index (created_at);

UPDATE news_articles SET created_at = updated_at WHERE created_at IS NULL;
