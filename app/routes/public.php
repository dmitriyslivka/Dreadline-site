<?php

declare(strict_types=1);
declare(strict_types=1);

use Broken\Core\Auth;
use Broken\Core\AdminStore;
use Broken\Core\Config;
use Broken\Core\Database;
use Broken\Core\DiscordOAuth;
use Broken\Core\Locale;
use Broken\Core\Logger;
use Broken\Core\Mailer;
use Broken\Core\MonitoringService;
use Broken\Core\NetworkData;
use Broken\Core\Request;
use Broken\Core\Response;
use Broken\Core\Router;
use Broken\Core\Security;
use Broken\Core\SteamOpenID;
use Broken\Core\TicketIntegration;
use Broken\Core\View;

$router->get('/servers', static fn (): Response => $render('servers', 'servers', ['title' => Locale::current() === 'en' ? 'Ukrainian Minecraft, DayZ and Garry’s Mod servers' : 'Українські сервери Minecraft, DayZ та Garry’s Mod', 'description' => Locale::current() === 'en' ? 'Browse KRAI NETWORK servers: Minecraft Anarchy Plus, Garry’s Mod KRAI City and DayZ Stalker RP KRAI ZONE. Check each direction, status and connection details.' : 'Переглядай сервери KRAI NETWORK: Minecraft Анархія Plus, Garry’s Mod KRAI City і DayZ Stalker RP KRAI ZONE. Перевіряй статус, режим і деталі кожного напряму.', 'servers' => MonitoringService::getServers(), 'plannedServers' => NetworkData::plannedServers(), 'structuredType' => 'CollectionPage', 'structuredData' => ['name' => Locale::current() === 'en' ? 'Ukrainian Minecraft, DayZ and Garry’s Mod servers' : 'Українські сервери Minecraft, DayZ та Garry’s Mod', 'url' => url('/servers', Locale::current())]]));

$router->get('/servers/{slug}', static function (Request $request, array $params): Response {
    $server = NetworkData::server((string) ($params['slug'] ?? ''));
    if ($server !== null) {
        $server = MonitoringService::getServerStatus((string) $server['slug']) ?? $server;
        $serverName = localized($server, 'name');
        $serverGame = (string) ($server['game'] ?? 'Game');
        $serverTitle = $serverName . ' — ' . $serverGame . ' сервер Україна';
        $serverDescription = localized($server, 'description') . ' Актуальний статус, режим і деталі підключення на KRAI NETWORK.';
        return Response::html(View::render('server', ['title' => $serverTitle, 'description' => $serverDescription, 'canonicalPath' => '/servers/' . $server['slug'], 'pageSlug' => 'server-detail', 'server' => $server, 'monitoringStatus' => MonitoringService::getServerStatus((string) $server['slug']), 'structuredType' => 'Service', 'structuredData' => ['name' => $serverName, 'url' => url('/servers/' . $server['slug']), 'image' => [rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . asset($server['image'] ?? 'assets/img/krai/network-hero.png')], 'description' => $serverDescription, 'serviceType' => $serverGame . ' game server', 'areaServed' => localized($server, 'location') ?: 'Ukraine', 'provider' => ['@type' => 'Organization', 'name' => 'KRAI NETWORK']]]));
    }
    return Response::html(View::render('errors/404', ['title' => t('errors.404_title', 'Сторінку не знайдено'), 'description' => t('errors.404_text', 'Можливо, адреса змінилася.'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
});

$router->get('/projects/{slug}', static function (Request $request, array $params): Response {
    $project = NetworkData::project((string) ($params['slug'] ?? ''));
    if ($project !== null && ($project['lifecycle'] ?? '') !== 'available') {
        $name = localized($project, 'name');
        $description = localized($project, 'direction') ?: localized($project, 'description');
        return Response::html(View::render('project', [
            'title' => $name,
            'description' => $description,
            'canonicalPath' => '/projects/' . $project['slug'],
            'pageSlug' => 'project',
            'project' => $project,
            'structuredType' => 'Service',
            'structuredData' => ['name' => $name, 'url' => url('/projects/' . $project['slug']), 'image' => [rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . asset($project['image'] ?? 'assets/img/krai/network-hero.png')], 'serviceType' => ($project['game'] ?? 'Game') . ' game direction', 'areaServed' => 'Ukraine', 'provider' => ['@type' => 'Organization', 'name' => 'KRAI NETWORK']],
        ]));
    }
    return Response::html(View::render('errors/404', ['title' => t('errors.404_title', 'Сторінку не знайдено'), 'description' => t('errors.404_text', 'Можливо, адреса змінилася.'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
});

$router->get('/modes/{slug}', static function (Request $request, array $params): Response {
    $mode = NetworkData::mode((string) ($params['slug'] ?? ''));
    if ($mode !== null) {
        $name = localized($mode, 'name');
        $description = localized($mode, 'description');
        $seoTitle = localized($mode, 'seo_title') ?: $name;
        $seoDescription = localized($mode, 'seo_description') ?: (localized($mode, 'short') ?: $description);
        return Response::html(View::render('mode', [
            'title' => $seoTitle,
            'description' => $seoDescription,
            'canonicalPath' => '/modes/' . $mode['slug'],
            'pageSlug' => 'mode-detail',
            'mode' => $mode,
            'structuredType' => 'Service',
            'structuredData' => ['name' => $name, 'url' => url('/modes/' . $mode['slug']), 'image' => [rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . asset($mode['image'] ?? 'assets/img/krai/network-hero.png')], 'description' => $seoDescription, 'serviceType' => ($mode['game'] ?? 'Game') . ' game mode', 'areaServed' => 'Ukraine', 'provider' => ['@type' => 'Organization', 'name' => 'KRAI NETWORK']],
        ]));
    }
    return Response::html(View::render('errors/404', ['title' => t('errors.404_title'), 'description' => t('errors.404_text'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
});

$router->get('/monitoring', static function () use ($render): Response {
    $monitoring = MonitoringService::getGlobalStats();
    return $render('monitoring', 'monitoring', ['title' => Locale::current() === 'en' ? 'Server monitoring' : 'Моніторинг серверів', 'description' => Locale::current() === 'en' ? 'Actual availability of KRAI NETWORK directions and verified live readings when they are connected.' : 'Фактичний стан напрямів KRAI NETWORK і підтверджені live-показники, коли вони доступні.', 'monitoring' => $monitoring, 'structuredType' => 'CollectionPage', 'structuredData' => ['name' => Locale::current() === 'en' ? 'KRAI NETWORK server monitoring' : 'Моніторинг серверів KRAI NETWORK', 'url' => url('/monitoring', Locale::current())], 'indexable' => ($monitoring['source'] ?? 'unavailable') === 'live']);
});

$router->get('/news', static function () use ($render): Response {
    // Opportunistic scheduler: due scheduled articles go live on every read.
    \Broken\Services\NewsService::publishDue();
    $articles = NetworkData::news();
    return $render('news', 'news', ['articles' => $articles, 'indexable' => $articles !== []]);
});

$router->get('/partners', static function (Request $request) use ($render): Response {
    $isEnglish = Locale::current() === 'en';
    $title = $isEnglish ? 'KRAI NETWORK partnership program' : 'Партнерська програма KRAI NETWORK';
    $description = $isEnglish
        ? 'Meet the communities working with KRAI NETWORK, explore partnership formats, and join Ukrainian Gamers Community on Discord.'
        : 'Знайомся зі спільнотами-партнерами KRAI NETWORK, дізнавайся про формати взаємодії та долучайся до Ukrainian Gamers Community у Discord.';
    return $render('partners', 'partners', [
        'title' => $title,
        'description' => $description,
        'canonicalPath' => '/partners',
        'partners' => NetworkData::partners(),
        'structuredType' => 'CollectionPage',
        'structuredData' => ['name' => $title, 'url' => url('/partners', Locale::current())],
    ]);
});

require __DIR__ . '/partner-intake.php';

$router->post('/partners/apply', static function (Request $request): Response {
    if (!Auth::check()) {
        return Response::json(['ok' => false, 'message' => 'Увійди, щоб надіслати заявку.'], 401);
    }
    $token = $request->header('X-CSRF-Token');
    if ($token === '') {
        $token = (string) ($request->input('_token') ?? '');
    }
    if (!Security::verifyCsrf($token) || !Security::rateLimit('partner-apply', 3, 3600)) {
        return Response::json(['ok' => false, 'message' => 'Запит відхилено. Спробуй пізніше.'], 419);
    }
    $payload = $request->json();
    if ($payload === []) {
        foreach (['name', 'contact', 'project_name', 'links', 'audience_size', 'description'] as $field) {
            $payload[$field] = $request->input($field, '');
        }
    }
    try {
        $application = \Broken\Services\PartnerService::submitApplication($payload, (int) Auth::user()['id'], $request->ip());
    } catch (\Broken\Core\ValidationException $exception) {
        return Response::json(['ok' => false, 'message' => $exception->getMessage(), 'fields' => $exception->errors], 422);
    } catch (Throwable $exception) {
        Logger::error('partners.apply', ['message' => $exception->getMessage()]);
        return Response::json(['ok' => false, 'message' => 'Не вдалося надіслати заявку. Спробуй пізніше.'], 500);
    }
    return Response::json(['ok' => true, 'application_id' => (int) $application['id']], 201);
});

$router->get('/news/{slug}', static function (Request $request, array $params): Response {
    \Broken\Services\NewsService::publishDue();
    $slug = (string) ($params['slug'] ?? '');
    $article = null;
    $isPreview = $request->string('preview') === '1';
    if ($isPreview && Auth::check() && Auth::can('news.view')) {
        // Staff preview: any status, never indexed.
        $article = \Broken\Services\NewsService::findBySlug($slug);
        if ($article !== null) {
            $locale = Locale::current();
            $article['category_uk'] = (string) $article['category'];
            $article['category_en'] = (string) $article['category'];
            $article['image'] = (string) ($article['cover_path'] ?? 'assets/img/krai/network-hero.png') ?: 'assets/img/krai/network-hero.png';
            $article['date'] = (string) ($article['published_at'] ?? $article['updated_at'] ?? '');
            $rawBodyUk = $article['body_uk'] ?? null;
            $rawBodyEn = $article['body_en'] ?: $rawBodyUk;
            $article['body_uk'] = [['html' => \Broken\Core\ContentDocument::render($rawBodyUk)]];
            $article['body_en'] = [['html' => \Broken\Core\ContentDocument::render($rawBodyEn)]];
        }
    } else {
        $article = NetworkData::article($slug);
    }
    if ($article !== null) {
        $cover = (string) ($article['image'] ?? 'assets/img/krai/network-hero.png');
        $coverFile = ltrim(webp_uri($cover), '/');
        $coverDimensions = str_starts_with($coverFile, 'assets/img/') && !str_contains($coverFile, '..') && is_file(PUBLIC_PATH . '/' . $coverFile)
            ? @getimagesize(PUBLIC_PATH . '/' . $coverFile) : false;
        $coverWidth = is_array($coverDimensions) ? (int) $coverDimensions[0] : 1600;
        $coverHeight = is_array($coverDimensions) ? (int) $coverDimensions[1] : 900;
        $published = trim((string) ($article['date'] ?? ''));
        $modified = trim((string) ($article['updated_at'] ?? $published));
        $isoDate = static function (string $date): ?string {
            try { return $date !== '' ? (new DateTimeImmutable($date, new DateTimeZone((string) Config::get('app.timezone', 'Europe/Kyiv'))))->format(DATE_ATOM) : null; }
            catch (Throwable) { return null; }
        };
        $shareImage = rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . webp($cover);
        return Response::html(View::render('article', [
            'title' => localized($article, 'seo_title') ?: localized($article, 'title'),
            'description' => localized($article, 'seo_description') ?: localized($article, 'excerpt'),
            'canonicalPath' => '/news/' . $article['slug'], 'pageSlug' => 'article', 'article' => $article,
            'indexable' => !$isPreview && ($article['robots_index'] ?? true),
            'robotsFollow' => (bool) ($article['robots_follow'] ?? true),
            'shareTitle' => localized($article, 'og_title') ?: localized($article, 'title'),
            'shareDescription' => localized($article, 'og_description') ?: localized($article, 'excerpt'),
            'shareImage' => $shareImage, 'shareImageAlt' => localized($article, 'title'),
            'shareImageWidth' => $coverWidth, 'shareImageHeight' => $coverHeight,
            'shareImageType' => is_array($coverDimensions) ? $coverDimensions['mime'] : 'image/webp',
            'shareType' => 'article', 'publishedTime' => $isoDate($published), 'modifiedTime' => $isoDate($modified),
            'coverWidth' => $coverWidth, 'coverHeight' => $coverHeight,
            'structuredType' => 'NewsArticle',
            'structuredData' => ['headline' => localized($article, 'title'), 'image' => [$shareImage],
                'datePublished' => $isoDate($published), 'dateModified' => $isoDate($modified),
                'inLanguage' => Locale::current(), 'mainEntityOfPage' => url('/news/' . $article['slug'], Locale::current()),
                'author' => ['@type' => 'Organization', 'name' => 'KRAI NETWORK'],
                'publisher' => ['@type' => 'Organization', 'name' => 'KRAI NETWORK']],
        ]));
    }
    return Response::html(View::render('errors/404', ['title' => t('errors.404_title'), 'description' => t('errors.404_text'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
});

// Custom pages managed from the admin panel (block document content).
$router->get('/pages/{slug}', static function (Request $request, array $params): Response {
    $slug = (string) ($params['slug'] ?? '');
    $isPreview = $request->string('preview') === '1';
    $page = \Broken\Services\PageService::findBySlug($slug);
    $canPreview = $isPreview && Auth::check() && (Auth::can('pages.manage') || Auth::can('pages.view'));
    if ($page === null || (($page['status'] ?? '') !== 'published' && !$canPreview)) {
        return Response::html(View::render('errors/404', ['title' => t('errors.404_title'), 'description' => t('errors.404_text'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
    }
    $locale = Locale::current();
    $title = ($locale === 'en' ? $page['title_en'] : $page['title_uk']) ?: ($locale === 'en' ? $page['title_uk'] : $page['title_en']) ?: 'KRAI NETWORK';
    $description = ($locale === 'en' ? $page['description_en'] : $page['description_uk']) ?: '';
    return Response::html(View::render('custom-page', [
        'title' => (string) $title,
        'description' => (string) $description,
        'canonicalPath' => '/pages/' . $slug,
        'pageSlug' => 'custom-page',
        'indexable' => !$isPreview && (int) $page['robots_index'] === 1,
        'robotsFollow' => (bool) ($page['robots_follow'] ?? true),
        'pageContent' => $locale === 'en' ? ($page['content_rendered_en'] ?: $page['content_rendered']) : ($page['content_rendered'] ?: $page['content_rendered_en']),
    ]));
});

$router->get('/rules', static function () use ($render): Response {
    $rulesCatalog = (array) content('rules_content', []);
    $storedRules = AdminStore::json('cms.rules', null);
    if (is_array($storedRules)) {
        $rulesCatalog = $storedRules;
    }
    $rulesPage = array_merge($rulesCatalog, (array) ($rulesCatalog[Locale::current()] ?? []));
    return $render('rules', 'rules', [
        'rules' => (array) ($rulesPage['items'] ?? []),
        'rulesCategories' => (array) ($rulesPage['categories'] ?? []),
        'rulesMeta' => $rulesPage,
    ]);
});

$router->get('/wiki', static function (): Response {
    return Response::html(View::render('wiki', ['title' => 'Wiki', 'description' => '', 'canonicalPath' => '/wiki', 'pageSlug' => 'wiki']));
});

$router->get('/roadmap', static fn (): Response => Response::redirect(path_url('/news'), 301));

$router->get('/store', static function () use ($render): Response {
    $products = NetworkData::products();
    return $render('store', 'store', ['products' => $products, 'indexable' => $products !== []]);
});

$router->get('/store/products/{key}', static function (Request $request, array $params): Response {
    $product = NetworkData::product((string) ($params['key'] ?? ''));
    if ($product !== null) {
        return Response::html(View::render('product', ['title' => localized($product, 'name'), 'description' => localized($product, 'description'), 'canonicalPath' => '/store/products/' . $product['key'], 'pageSlug' => 'product', 'product' => $product, 'structuredType' => 'Product', 'structuredData' => ['image' => [rtrim((string) Config::get('app.url', 'https://krai.network'), '/') . asset($product['image'] ?? 'assets/img/krai/premium.png')], 'offers' => ['@type' => 'Offer', 'priceCurrency' => 'UAH', 'price' => (string) ($product['price'] ?? 0), 'availability' => 'https://schema.org/OutOfStock', 'url' => url('/store/products/' . $product['key'])]]]));
    }
    return Response::html(View::render('errors/404', ['title' => t('errors.404_title'), 'description' => t('errors.404_text'), 'canonicalPath' => '/404', 'pageSlug' => '404', 'indexable' => false]), 404);
});

$router->get('/cart', static fn (): Response => $render('cart', 'cart', ['indexable' => false]));

$router->get('/checkout', static fn (): Response => $render('checkout', 'checkout', ['indexable' => false]));

$router->post('/internal/integrations/discord/tickets', static function (Request $request): Response {
    if (!TicketIntegration::verifyWebhook($request)) {
        return Response::json(['ok' => false, 'error' => 'UNAUTHORIZED'], 401);
    }
    $raw = $request->rawBody();
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        return Response::json(['ok' => false, 'error' => 'INVALID_JSON'], 422);
    }
    return TicketIntegration::webhook($request, $payload);
});

$router->get('/start', static fn (): Response => Response::redirect(path_url('/servers/minecraft-anarchy-plus'), 301));

$router->get('/commands', static fn (): Response => Response::redirect(path_url('/wiki'), 301));

$router->get('/store/packages', static fn (): Response => Response::redirect(path_url('/store'), 301));

foreach (['privacy', 'terms', 'cookies'] as $legalPage) {
    $router->get('/' . $legalPage, static function () use ($render, $legalPage): Response {
        return $render('legal', $legalPage);
    });
}
$router->get('/api/status', static fn (): Response => Response::json(MonitoringService::payload()));
