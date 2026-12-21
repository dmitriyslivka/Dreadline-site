<?php
declare(strict_types=1);
require dirname(__DIR__) . '/backend/assert-safe-target.php';
use Broken\Core\Database;
foreach ([
    "DELETE FROM partner_applications WHERE project_name LIKE 'qa-admin-partner-%'",
    "DELETE FROM career_applications WHERE name LIKE 'QAAdmin%' OR vacancy_id IN (SELECT id FROM career_vacancies WHERE slug LIKE 'qa-admin-%')",
    "DELETE FROM career_vacancies WHERE slug LIKE 'qa-admin-%'",
    "DELETE FROM article_revisions WHERE article_id IN (SELECT id FROM news_articles WHERE slug LIKE 'qa-admin-%')",
    "DELETE FROM article_tag WHERE article_id IN (SELECT id FROM news_articles WHERE slug LIKE 'qa-admin-%')",
    "DELETE FROM news_articles WHERE slug LIKE 'qa-admin-%'",
    "DELETE FROM site_pages WHERE slug LIKE 'qa-admin-%'",
] as $sql) { Database::execute($sql); }
echo "Owned CMS QA fixtures removed from the isolated test database.\n";
