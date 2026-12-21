<?php

declare(strict_types=1);

use Broken\Core\Locale;
use Broken\Core\RemasterContent;
use Broken\Core\View;

require dirname(__DIR__) . '/app/bootstrap.php';

$checks = 0;
$expect = static function (bool $condition, string $message) use (&$checks): void {
    $checks++;
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$modeSlugs = array_keys(RemasterContent::data()['modes']);
$expect(count($modeSlugs) === 7, 'All seven existing mode URLs must be retained.');
$expect($modeSlugs[0] === 'minecraft-anarchy-plus', 'The public Anarchy mode must lead the list.');
foreach (['uk', 'en'] as $locale) {
    $titles = [];
    foreach (RemasterContent::modes($locale) as $mode) {
        foreach (['name', 'tagline', 'lead', 'title', 'description', 'audience'] as $field) {
            $expect(trim($mode[$field]) !== '', $locale . ': missing ' . $field . ' for ' . $mode['slug']);
        }
        $expect(count($mode['points']) === 3, $mode['slug'] . ': the short overview must contain three complete points.');
        $expect(is_file(PUBLIC_PATH . '/' . $mode['image']), 'Missing supplied mode artwork: ' . $mode['image']);
        $expect(!isset($titles[$mode['title']]), 'Duplicate mode title: ' . $mode['title']);
        $titles[$mode['title']] = true;
        if ($locale === 'en') {
            $expect(preg_match('/[\p{Cyrillic}]/u', json_encode($mode, JSON_UNESCAPED_UNICODE)) !== 1, 'English mode copy contains untranslated text.');
        }
    }
    foreach (RemasterContent::landings($locale) as $landing) {
        $expect(is_file(PUBLIC_PATH . '/' . $landing['image']), 'Missing game artwork.');
        $expect(count($landing['faq']) >= 3, 'Game landing needs practical answers.');
        foreach ($landing['mode_slugs'] as $slug) {
            $expect(RemasterContent::mode($slug, $locale) !== null, 'Game landing links to a missing mode.');
        }
    }
}

$expect(RemasterContent::connection(['ip' => 'mc.krai.network', 'port' => 25565]) === 'mc.krai.network', 'The standard Minecraft port should not clutter the address.');
$expect(RemasterContent::connection(['ip' => 'private-beta.invalid', 'port' => 2302, 'connection_hidden' => true]) === '', 'A private beta address must never become a copy target.');
$expect(RemasterContent::connection(['ip' => 'private-beta.invalid', 'status' => 'beta']) === '', 'Closed beta access must stay private even if its hidden flag is missing.');
$expect(RemasterContent::snapshotVersion(['version' => 'unverified-version', 'source' => 'unavailable']) === '', 'A configured version is not a received snapshot.');
$expect(RemasterContent::snapshotVersion(['version' => '1.21.11', 'source' => 'live']) === '1.21.11', 'The snapshot version should remain usable.');
$expect(RemasterContent::serverVersion(['version' => '1.21.11', 'source' => 'unavailable']) === '1.21.11', 'The actual server-row version remains visible without claiming it is a measurement or client range.');
$expect(RemasterContent::serverStatus(['status' => 'online', 'source' => 'unavailable', 'ip' => 'mc.krai.network']) === 'public', 'Configured online release is public access, not measured Online.');
$expect(RemasterContent::serverStatus(['status' => 'offline', 'source' => 'unavailable', 'ip' => 'mc.krai.network']) === 'public', 'Configured offline is not a fresh availability measurement.');
$expect(RemasterContent::serverStatus(['status' => 'online', 'source' => 'live']) === 'online', 'A fresh measured online state remains online.');
$expect(RemasterContent::serverStatus(['status' => 'online', 'source' => 'stale', 'ip' => 'mc.krai.network']) === 'stale', 'Stale readings must not look live.');
$expect(RemasterContent::serverStatus(['status' => 'online', 'source' => 'live', 'maintenance_admin' => true]) === 'maintenance', 'Manual maintenance overrides monitoring.');
$expect(RemasterContent::serverStatus(['status' => 'online', 'source' => 'live'], 'beta') === 'beta', 'A beta remains limited access.');

Locale::set('en');
$privateBeta = View::render('server', ['server' => ['slug' => 'gmod-krai-city', 'game' => 'Garry’s Mod', 'ip' => 'private-beta.invalid', 'status' => 'beta', 'source' => 'live', 'online' => 987, 'max' => 999]], false);
$expect(!str_contains($privateBeta, 'private-beta.invalid'), 'The beta template leaked a private address.');
$expect(!str_contains($privateBeta, '987') && !str_contains($privateBeta, '999'), 'Closed beta must not display preview player counts.');
$unavailable = View::render('server', ['server' => ['slug' => 'minecraft-anarchy-plus', 'game' => 'Minecraft', 'ip' => 'mc.krai.network', 'status' => 'online', 'source' => 'unavailable', 'online' => 987, 'version' => '1.21.11']], false);
$expect(!str_contains($unavailable, '987') && !str_contains($unavailable, 'data-state="online"'), 'Unavailable monitoring must not turn a release flag into live Online or show player counts.');
$expect(str_contains($unavailable, 'data-state="public"') && str_contains($unavailable, '1.21.11'), 'Public access and server version should remain clear without a measured response.');

$savedServers = $GLOBALS['__network_servers'] ?? null;
$homeServer = ['slug' => 'minecraft-anarchy-plus', 'game' => 'Minecraft', 'lifecycle' => 'available', 'ip' => 'server-fixture.invalid', 'port' => 25575, 'status' => 'online', 'source' => 'unavailable', 'version' => '1.99-test'];
$GLOBALS['__network_servers'] = [$homeServer];
$homeFixture = View::render('home', ['locale' => 'en', 'servers' => [$homeServer]], false);
$expect(str_contains($homeFixture, 'data-copy="server-fixture.invalid:25575"') && !str_contains($homeFixture, 'mc.krai.network'), 'The homepage must use the operational address, not a second hardcoded address.');
$expect(str_contains($homeFixture, 'server version 1.99-test') && !str_contains($homeFixture, '1.21.11'), 'The homepage must use the actual row version with server-version wording.');
$expect(!str_contains($homeFixture, 'Minecraft Java 1.99-test'), 'The homepage must not turn a server version into an exact required client version.');
$GLOBALS['__network_servers'] = [];
$homeWithoutServer = View::render('home', ['locale' => 'en', 'servers' => []], false);
$expect(!str_contains($homeWithoutServer, 'Open access'), 'A missing actual server must not be advertised as open access.');
if ($savedServers === null) { unset($GLOBALS['__network_servers']); } else { $GLOBALS['__network_servers'] = $savedServers; }

$base = rtrim((string) ($argv[1] ?? ''), '/');
if ($base !== '') {
    $paths = ['/wiki', '/projects/minecraft-future', '/projects/rust-future', '/projects/arma-reforger', '/servers/minecraft-anarchy-plus', '/servers/gmod-krai-city', '/servers/dayz-krai-zone'];
    foreach ($modeSlugs as $slug) {
        $paths[] = '/modes/' . $slug;
    }
    foreach (array_keys(RemasterContent::landings()) as $slug) {
        $paths[] = '/' . $slug;
    }
    $titles = [];
    foreach (['uk' => '', 'en' => '/en'] as $locale => $prefix) {
        foreach ($paths as $path) {
            $requestPath = $prefix . $path;
            $curl = curl_init($base . $requestPath);
            curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_FOLLOWLOCATION => false]);
            $html = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            curl_close($curl);
            $expect($status === 200 && is_string($html), $requestPath . ' did not return HTTP 200.');
            $doc = new DOMDocument();
            libxml_use_internal_errors(true);
            $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
            libxml_clear_errors();
            $xpath = new DOMXPath($doc);
            $expect($xpath->evaluate('string(/html/@lang)') === $locale, $requestPath . ': wrong HTML language.');
            $expect((int) $xpath->evaluate('count(//main//h1)') === 1, $requestPath . ': expected one visible H1.');
            $pageTitle = $xpath->evaluate('string(//title)');
            $expect($pageTitle !== '' && !isset($titles[$pageTitle]), $requestPath . ': title is empty or duplicates another page.');
            $titles[$pageTitle] = true;
            $expect(mb_strlen($xpath->evaluate('string(//meta[@name="description"]/@content)')) > 35, $requestPath . ': missing useful description.');
            $canonical = $xpath->evaluate('string(//link[@rel="canonical"]/@href)');
            $expect(parse_url($canonical, PHP_URL_PATH) === $requestPath, $requestPath . ': canonical does not preserve the locale.');
            $expect(parse_url($xpath->evaluate('string(//link[@hreflang="en"]/@href)'), PHP_URL_PATH) === '/en' . $path, $requestPath . ': English alternate is wrong.');
            $expect(parse_url($xpath->evaluate('string(//link[@hreflang="uk"]/@href)'), PHP_URL_PATH) === $path, $requestPath . ': Ukrainian alternate is wrong.');
            $main = $xpath->evaluate('string(//main)');
            $expect(!str_contains($main, '1.21.8'), $requestPath . ': obsolete hardcoded Minecraft version.');
            if ($locale === 'en') {
                $expect(preg_match('/[\p{Cyrillic}]/u', $main) !== 1, $requestPath . ': untranslated English page body.');
            }
            foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
                $schema = json_decode($script->textContent, true, 512, JSON_THROW_ON_ERROR);
                if (($schema['@type'] ?? '') === 'FAQPage') {
                    foreach ($schema['mainEntity'] as $question) {
                        $expect(str_contains($main, $question['name']) && str_contains($main, $question['acceptedAnswer']['text']), $requestPath . ': FAQ schema must match visible answers.');
                    }
                }
            }
        }
    }
}

echo 'PASS: ' . $checks . ' content, disclosure' . ($base !== '' ? ', bilingual route and metadata' : '') . " checks.\n";
