<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
use Broken\Core\Auth;
use Broken\Core\Config;
use Broken\Core\Database;
if (PHP_SAPI !== 'cli' || Config::get('app.environment') !== 'local'
    || Config::get('database.name') !== 'krai_atlas'
    || !in_array(Config::get('database.host'), ['127.0.0.1', 'localhost', '::1'], true)
    || !in_array(parse_url((string) Config::get('app.url'), PHP_URL_HOST), ['127.0.0.1', 'localhost', '[::1]'], true)) {
    throw new RuntimeException('Local owner creation is restricted to the isolated Atlas loopback database.');
}
$credentialsFile = BASE_PATH . '/storage/local-runtime/admin-credentials.json';
if (!is_file($credentialsFile)) {
    $email = 'atlas-owner@example.test';
    if (Database::one('SELECT id FROM users WHERE email = :email', ['email' => $email]) !== null) {
        throw new RuntimeException('The local account exists without its private credential file; reset it explicitly.');
    }
    $password = bin2hex(random_bytes(16));
    $user = Auth::registerWithEmail($email, 'AtlasOwner', $password);
    Database::execute("UPDATE users SET role = 'owner', email_verified_at = NOW() WHERE id = :id", ['id' => $user['id']]);
    file_put_contents($credentialsFile, json_encode(['url' => Config::get('app.url') . '/login', 'adminUrl' => Config::get('app.url') . '/admin', 'email' => $email, 'password' => $password, 'scope' => 'Private local Atlas owner only; never deploy this file.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($credentialsFile, 0600);
}
echo "Private local owner is ready; credentials are stored only in storage/local-runtime/admin-credentials.json.\n";
$newsSource = BASE_PATH . '/resources/content/news/night-of-lanterns-rc1.json';
if (is_file($newsSource)) {
    $article = json_decode((string) file_get_contents($newsSource), true, 512, JSON_THROW_ON_ERROR);
    // Verified publication time supplied by the owner; the source export omitted it.
    $article['published_at'] = $article['published_at'] ?: '2026-11-02 04:42:47';
    if (\Broken\Services\NewsService::findBySlug((string) $article['slug']) === null) {
        \Broken\Services\NewsService::create($article, new \Broken\Core\Request('POST', '/local-import', [], []), 0);
        echo "Imported the existing RC1 news source into the local CMS.\n";
    }
    $dateMarker = BASE_PATH . '/storage/local-runtime/rc1-publication-metadata.json';
    if (!is_file($dateMarker)) {
        Database::execute('UPDATE news_articles SET published_at = :published, created_at = :created, updated_at = :modified WHERE slug = :slug AND author_id IS NULL', ['published' => $article['published_at'], 'created' => $article['published_at'], 'modified' => $article['published_at'], 'slug' => $article['slug']]);
        file_put_contents($dateMarker, json_encode(['slug' => $article['slug'], 'published_at' => $article['published_at'], 'source' => 'Owner-verified Europe/Kyiv publication time.'], JSON_PRETTY_PRINT), LOCK_EX);
    }
}
