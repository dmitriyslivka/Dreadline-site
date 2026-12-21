<?php

declare(strict_types=1);

use Broken\Core\AdminStore;
use Broken\Core\Database;
use Broken\Core\MediaLibrary;
use Broken\Core\Request;
use Broken\Core\ValidationException;
use Broken\Services\FulfillmentService;
use Broken\Services\GameServerService;
use Broken\Services\GameService;
use Broken\Services\NewsService;
use Broken\Services\OrderService;
use Broken\Services\PartnerService;
use Broken\Services\PaymentService;
use Broken\Services\StoreService;
use Broken\Services\UserAdminService;

if (!Database::available()) {
    echo "SKIP: database unavailable\n";
    return;
}

$stubRequest = static fn (): Request => new Request('POST', '/test', [], []);
$actorId = (int) (Database::one('SELECT id FROM users ORDER BY id LIMIT 1')['id'] ?? 0);
assert_true($actorId > 0, 'test needs at least one user row');

$GLOBALS['__test_order_ids'] = [];

$cleanup = [
    'DELETE FROM article_revisions WHERE article_id IN (SELECT id FROM news_articles WHERE slug LIKE \'test-%\')',
    'DELETE FROM article_tag WHERE article_id IN (SELECT id FROM news_articles WHERE slug LIKE \'test-%\')',
    'DELETE FROM news_tags WHERE slug LIKE \'test-%\'',
    'DELETE FROM news_articles WHERE slug LIKE \'test-%\' OR title_uk IN (\'Тестова новина\', \'Новий заголовок\')',
    'DELETE FROM product_catalog WHERE product_key LIKE \'test-%\'',
    'DELETE FROM partners WHERE slug LIKE \'test-%\'',
    'DELETE FROM partner_tiers WHERE slug = \'test-tier\'',
    'DELETE FROM partner_applications WHERE project_name LIKE \'TestProj%\'',
    'DELETE FROM server_status_snapshots WHERE server_key LIKE \'test-%\'',
    'DELETE FROM game_servers WHERE slug LIKE \'test-%\'',
    'DELETE FROM games WHERE slug LIKE \'test-%\'',
    'DELETE FROM user_notes WHERE note LIKE \'TestNote%\'',
    "DELETE FROM media WHERE original_filename = 'test-image.png'",
    "DELETE FROM promo_codes WHERE code = 'TESTPROMO'",
    'DELETE FROM entitlements WHERE product_key LIKE \'test-%\'',
    'DELETE FROM payments WHERE provider_transaction_id LIKE \'tx-%\'',
    'DELETE FROM order_items WHERE product_key LIKE \'test-%\'',
    'DELETE FROM orders WHERE public_code LIKE \'KRAI-ORD-%\'',
    "DELETE FROM settings WHERE setting_key = 'rbac.permissions'",
];

// Pre-clean guarantees a deterministic starting state even after failed runs.
foreach ($cleanup as $preSql) {
    try {
        Database::execute($preSql);
    } catch (Throwable) {
    }
}

// --------------------------------------------------------------- games CRUD

test('db: games CRUD + enable/archive/reorder', function () use ($stubRequest, $actorId, &$gameIds) {
    $game = GameService::create(['name' => 'Test Game', 'slug' => 'test-game', 'short_name' => 'TG', 'enabled' => true], $stubRequest(), $actorId);
    assert_true((int) $game['id'] > 0);
    $gameIds = [(int) $game['id']];

    assert_throws(ValidationException::class, fn () => GameService::create(['name' => 'Dup', 'slug' => 'test-game'], $stubRequest(), $actorId), 'duplicate slug rejected');

    $updated = GameService::update((int) $game['id'], ['name' => 'Test Game 2', 'slug' => 'test-game', 'enabled' => true], $stubRequest(), $actorId);
    assert_equal('Test Game 2', $updated['name']);

    GameService::setEnabled((int) $game['id'], false, $stubRequest(), $actorId);
    assert_equal(0, (int) GameService::find((int) $game['id'])['enabled']);

    GameService::setArchived((int) $game['id'], true, $stubRequest(), $actorId);
    assert_true(GameService::find((int) $game['id'])['archived_at'] !== null);
});

// ------------------------------------------------------------- servers CRUD

test('db: servers CRUD + flags + monitoring ingest', function () use ($stubRequest, $actorId, $gameIds) {
    $realGame = GameService::find((int) (Database::one('SELECT id FROM games WHERE slug = \'minecraft\'')['id'] ?? 0));
    $server = GameServerService::create([
        'game_id' => (int) $realGame['id'],
        'name' => 'Test Server',
        'slug' => 'test-server',
        'host' => 'mc.test.krai.network',
        'port' => 25565,
        'release_status' => 'online',
        'visible' => true,
        'max_players' => 100,
    ], $stubRequest(), $actorId);
    assert_true((int) $server['id'] > 0);
    assert_equal('online', $server['release_status']);

    GameServerService::setFlag((int) $server['id'], 'maintenance_mode', true, $stubRequest(), $actorId);
    assert_equal(1, (int) GameServerService::find((int) $server['id'])['maintenance_mode']);
    GameServerService::setFlag((int) $server['id'], 'maintenance_mode', false, $stubRequest(), $actorId);

    // Ingest writes live state + history for the new server.
    $result = GameServerService::ingest('test-server', [
        'schema' => 'krai-monitor/v1', 'server_key' => 'test-server', 'online' => true, 'status' => 'online',
        'players' => ['online' => 7, 'max' => 100], 'performance' => ['ping_ms' => 42], 'map' => 'world',
    ]);
    assert_equal('online', $result['status']);
    $monitor = Database::one('SELECT * FROM server_monitoring WHERE server_id = :id', ['id' => $server['id']]);
    assert_equal(7, (int) $monitor['current_players']);
    assert_equal(42, (int) $monitor['ping']);
    assert_equal(1, (int) Database::one('SELECT COUNT(*) c FROM server_status_snapshots WHERE server_key = \'test-server\'')['c']);

    GameServerService::setArchived((int) $server['id'], true, $stubRequest(), $actorId);
    assert_equal('archived', GameServerService::find((int) $server['id'])['release_status']);
});

// ------------------------------------------------------------ partners CRUD

test('db: partner tiers + partner CRUD + application', function () use ($stubRequest, $actorId) {
    $tier = PartnerService::createTier(['name' => 'TestTier', 'slug' => 'test-tier', 'display_name_uk' => 'Тест', 'display_name_en' => 'Test', 'enabled' => true], $stubRequest(), $actorId);
    $partner = PartnerService::create([
        'name' => 'Test Partner', 'slug' => 'test-partner', 'tier_id' => (int) $tier['id'], 'website_url' => 'https://example.com', 'visible' => true,
    ], $stubRequest(), $actorId);
    assert_equal('test-tier', $partner['tier_slug']);

    PartnerService::setTier((int) $partner['id'], null, $stubRequest(), $actorId);
    assert_true(PartnerService::find((int) $partner['id'])['tier_id'] === null);

    $application = PartnerService::submitApplication(['name' => 'Applicant', 'contact' => '@applicant', 'project_name' => 'TestProj'], null, '127.0.0.1');
    assert_equal('pending', $application['status']);
    $reviewed = PartnerService::updateApplication((int) $application['id'], ['status' => 'reviewing'], $stubRequest(), $actorId);
    assert_equal('reviewing', $reviewed['status']);

    // Tier in use cannot be deleted.
    PartnerService::setTier((int) $partner['id'], (int) $tier['id'], $stubRequest(), $actorId);
    assert_throws(ValidationException::class, fn () => PartnerService::deleteTier((int) $tier['id'], $stubRequest(), $actorId));
});

// ------------------------------------------------------------- news lifecycle

test('db: news draft → autosave → publish → revision restore → schedule', function () use ($stubRequest, $actorId) {
    $category = NewsService::categories()[0] ?? null;
    assert_true($category !== null, 'seeded category expected');

    $article = NewsService::create([
        'slug' => 'test-article', 'title_uk' => 'Тестова новина', 'status' => 'draft',
        'category_id' => (int) $category['id'],
        'content_json' => ['schema' => 'krai/doc/v1', 'blocks' => [
            ['type' => 'paragraph', 'text' => 'Перший **блок**'],
            ['type' => 'heading', 'text' => 'Секція', 'level' => 2],
        ]],
        'tags' => ['тест', 'krai'],
    ], $stubRequest(), $actorId);
    assert_equal('draft', $article['status']);
    assert_true(str_contains($article['body_rendered_uk'], '<strong>блок</strong>'));
    assert_equal(['krai', 'тест'], $article['tags']);

    // Autosave does not create revisions and does not publish.
    $autosave = NewsService::autosave((int) $article['id'], ['title_uk' => 'Тестова новина (чернетка)', 'content_json' => ['schema' => 'krai/doc/v1', 'blocks' => [['type' => 'paragraph', 'text' => 'Оновлено']]]], $actorId);
    assert_true($autosave['last_autosaved_at'] !== null);
    assert_equal(1, count(NewsService::revisions((int) $article['id'])), 'autosave must not add revisions');
    assert_equal('draft', NewsService::find((int) $article['id'])['status']);

    // Publish now.
    $published = NewsService::publish((int) $article['id'], [], $stubRequest(), $actorId);
    assert_equal('published', $published['status']);
    assert_equal(1, (int) $published['is_published']);
    assert_true($published['published_at'] !== null);

    // Scheduled future publication flips to scheduled, then publishDue keeps it until due.
    $scheduled = NewsService::publish((int) $article['id'], ['scheduled_at' => date('Y-m-d H:i:s', time() + 3600)], $stubRequest(), $actorId);
    assert_equal('scheduled', $scheduled['status']);
    NewsService::publishDue();
    assert_equal('scheduled', NewsService::find((int) $article['id'])['status'], 'future article must not publish early');

    // Publish + edit → revisions; restore brings old title back as a NEW revision.
    NewsService::publish((int) $article['id'], [], $stubRequest(), $actorId);
    NewsService::update((int) $article['id'], ['title_uk' => 'Новий заголовок', 'status' => 'published'], $stubRequest(), $actorId);
    $revisions = NewsService::revisions((int) $article['id']);
    assert_true(count($revisions) >= 2, 'create + update each snapshot a revision');
    $restored = NewsService::restoreRevision((int) $article['id'], 1, $stubRequest(), $actorId);
    assert_equal('Тестова новина', $restored['title_uk']);
    assert_true(count(NewsService::revisions((int) $article['id'])) > count($revisions), 'restore appends a revision');

    // Slug change records a 301 redirect through the existing engine.
    NewsService::update((int) $article['id'], ['title_uk' => 'Новий заголовок', 'slug' => 'test-article-renamed', 'status' => 'published'], $stubRequest(), $actorId);
    $redirects = (array) AdminStore::json('cms.redirects', []);
    assert_true(in_array('/news/test-article', array_map(static fn(array $r): string => $r['from'] ?? '', $redirects), true));
});

// ------------------------------------------------------ store + order cycle

test('db: product + order cycle with idempotent payment and fulfillment', function () use ($stubRequest, $actorId) {
    $game = Database::one('SELECT id FROM games WHERE slug = \'minecraft\'');
    $product = StoreService::saveProduct(null, [
        'product_key' => 'test-product', 'name' => 'Тестовий привілей', 'game_id' => (int) $game['id'],
        'product_type' => 'Привілей', 'price' => 100, 'currency' => 'UAH', 'is_active' => true,
        'fulfillment_type' => 'entitlement', 'availability' => 'available',
    ], $stubRequest(), $actorId);
    assert_equal('entitlement', $product['fulfillment_type']);

    $order = OrderService::createFromCheckout($actorId, [['key' => 'test-product', 'quantity' => 2]], null, $stubRequest());
    $GLOBALS['__test_order_ids'][] = (int) $order['id'];
    assert_true(str_starts_with($order['public_code'], 'KRAI-ORD-'));
    assert_equal(200.0, (float) $order['total']);
    assert_equal(1, count($order['items']), 'one line item for one product');
    assert_equal(2, (int) $order['items'][0]['quantity']);
    assert_equal('Тестовий привілей', $order['items'][0]['product_snapshot']['name'], 'snapshot frozen');
    assert_equal('unpaid', $order['payment_status']);

    // Client cannot dictate price: quantity only.
    assert_throws(ValidationException::class, fn () => OrderService::createFromCheckout($actorId, [['key' => 'unknown-key', 'quantity' => 1]], null, $stubRequest()));

    // Promo: discount applied from the DB row and used_count incremented once.
    Database::execute(
        "INSERT INTO promo_codes (code, discount_type, discount_value, max_uses, is_active, created_at, updated_at)
         VALUES ('TESTPROMO', 'percent', 10, 5, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE is_active = 1",
    );
    $promoOrder = OrderService::createFromCheckout($actorId, [['key' => 'test-product', 'quantity' => 1]], 'TESTPROMO', $stubRequest());
    $GLOBALS['__test_order_ids'][] = (int) $promoOrder['id'];
    assert_equal(10.0, (float) $promoOrder['discount']);
    assert_equal(90.0, (float) $promoOrder['total']);
    assert_equal(1, (int) Database::one("SELECT used_count c FROM promo_codes WHERE code = 'TESTPROMO'")['c']);

    // markPaid is idempotent — one payment row, repeated call returns quietly.
    $txA = 'tx-a-' . uniqid();
    $txB = 'tx-b-' . uniqid();
    $paid = OrderService::markPaid((int) $order['id'], 'manual', $txA, 200.0, $stubRequest(), $actorId);
    assert_equal('paid', $paid['payment_status']);
    OrderService::markPaid((int) $order['id'], 'manual', $txB, 200.0, $stubRequest(), $actorId);
    assert_equal(1, (int) Database::one('SELECT COUNT(*) c FROM payments WHERE order_id = :id', ['id' => $order['id']])['c']);

    // Fulfillment issues entitlements exactly once.
    $fulfilled = FulfillmentService::fulfillOrder((int) $order['id'], $stubRequest(), $actorId);
    assert_equal('fulfilled', $fulfilled['fulfillment_status']);
    assert_equal(1, (int) Database::one('SELECT COUNT(*) c FROM entitlements WHERE order_id = :id', ['id' => $order['id']])['c']);
    FulfillmentService::fulfillOrder((int) $order['id'], $stubRequest(), $actorId);
    assert_equal(1, (int) Database::one('SELECT COUNT(*) c FROM entitlements WHERE order_id = :id', ['id' => $order['id']])['c'], 'no double issue');
    assert_equal(1, (int) Database::one("SELECT COUNT(*) c FROM fulfillment_attempts WHERE order_item_id = :item AND status = 'success'", ['item' => $order['items'][0]['id']])['c']);
});

test('db: payment webhook is idempotent', function () use ($stubRequest, $actorId) {
    $product = StoreService::saveProduct(null, [
        'product_key' => 'test-product-2', 'name' => 'Другий', 'game' => 'Minecraft',
        'product_type' => 'Товар', 'price' => 50, 'currency' => 'UAH', 'is_active' => true,
        'fulfillment_type' => 'entitlement', 'availability' => 'available',
    ], $stubRequest(), $actorId);
    $order = OrderService::createFromCheckout($actorId, [['key' => 'test-product-2', 'quantity' => 1]], null, $stubRequest());
    $GLOBALS['__test_order_ids'][] = (int) $order['id'];

    $secret = 'test-webhook-secret';
    $ref = new ReflectionClass(\Broken\Core\Config::class);
    $property = $ref->getProperty('items');
    $property->setAccessible(true);
    $config = $property->getValue();
    $config['payments'] = ['webhook_secret' => $secret];
    $property->setValue(null, $config);

    $body = json_encode(['event' => 'payment.succeeded', 'payment' => [
        'provider' => 'testprovider', 'provider_transaction_id' => 'webhook-tx-1', 'order_code' => $order['public_code'], 'amount' => 50, 'status' => 'paid',
    ]], JSON_THROW_ON_ERROR);
    $signature = hash_hmac('sha256', $body, $secret);
    $makeRequest = static function (string $sig) use ($body): Request {
        $_SERVER['HTTP_X_KRAI_SIGNATURE'] = $sig;
        $_SERVER['CONTENT_TYPE'] = 'application/json';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        return new Request('POST', '/api/payments/webhook', [], [], $body);
    };

    $first = PaymentService::handleWebhook($makeRequest($signature), json_decode($body, true));
    assert_true($first['ok'], 'webhook accepted');
    $second = PaymentService::handleWebhook($makeRequest($signature), json_decode($body, true));
    assert_true($second['duplicate'], 'replayed webhook detected as duplicate');

    $badSignature = PaymentService::handleWebhook($makeRequest('deadbeef'), json_decode($body, true));
    assert_equal('INVALID_SIGNATURE', $badSignature['error']);

    assert_equal('paid', OrderService::find((int) $order['id'])['payment_status']);
    assert_equal(1, (int) Database::one('SELECT COUNT(*) c FROM entitlements WHERE order_id = :id', ['id' => $order['id']])['c'], 'auto-fulfilled once');
    unset($_SERVER['HTTP_X_KRAI_SIGNATURE']);
});

// ---------------------------------------------------------------- users

test('db: user notes + audit history', function () use ($stubRequest, $actorId) {
    $note = UserAdminService::addNote($actorId, 'TestNote: внутрішня нотатка', $stubRequest(), $actorId);
    assert_true((int) $note['id'] > 0);
    $detail = UserAdminService::detail($actorId);
    assert_true(count($detail['notes']) >= 1);
    assert_true(count($detail['audit_history']) >= 1, 'audit history visible in profile');
});

// ---------------------------------------------------------------- media

test('db: media store → references → delete', function () use ($actorId) {
    $png = tempnam(sys_get_temp_dir(), 'krai') . '.png';
    $image = imagecreatetruecolor(8, 8);
    imagepng($image, $png);
    imagedestroy($image);
    $media = MediaLibrary::store(['tmp_name' => $png, 'name' => 'test-image.png', 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($png)], $actorId);
    assert_true((int) $media['id'] > 0);
    assert_equal(8, (int) $media['width']);

    $references = MediaLibrary::references((int) $media['id']);
    assert_equal([], $references, 'fresh upload has no references');
    MediaLibrary::delete((int) $media['id']);
    assert_true(MediaLibrary::find((int) $media['id']) === null, 'media row deleted');
});

// ------------------------------------------------- cleanup everything created

test('db: cleanup test rows', function () use ($cleanup) {
    foreach ($GLOBALS['__test_order_ids'] as $orderId) {
        try {
            // Entitlements keep history with order_id nulled; attempts and
            // payments cascade with their rows.
            Database::execute('DELETE FROM entitlements WHERE order_id = :id', ['id' => $orderId]);
            Database::execute('DELETE FROM orders WHERE id = :id', ['id' => $orderId]);
        } catch (Throwable) {
            // best-effort cleanup
        }
    }
    foreach ($cleanup as $sql) {
        try {
            Database::execute($sql);
        } catch (Throwable) {
            // best-effort cleanup
        }
    }
    assert_true(true);
});
