<?php

declare(strict_types=1);

use Broken\Core\Locale;
use Broken\Core\MonitoringService;
use Broken\Core\NetworkData;
use Broken\Core\RemasterContent;
use Broken\Core\Response;
use Broken\Core\View;

foreach (array_keys(RemasterContent::landings()) as $seoSlug) {
    $router->get('/' . $seoSlug, static function () use ($seoSlug): Response {
        $copy = RemasterContent::landings()[$seoSlug];
        $server = NetworkData::server($copy['server_slug']);
        $server = $server ? (MonitoringService::getServerStatus($copy['server_slug']) ?? $server) : null;
        $modes = array_values(array_filter(array_map(static fn (string $slug): ?array => RemasterContent::mode($slug), $copy['mode_slugs'])));
        return Response::html(View::render('seo-landing', [
            'title' => $copy['title'], 'description' => $copy['description'],
            'canonicalPath' => '/' . $seoSlug, 'pageSlug' => 'seo-landing-' . $seoSlug,
            'seoCopy' => $copy, 'seoServer' => $server, 'seoModes' => $modes,
            'structuredType' => 'CollectionPage',
            'structuredData' => ['name' => $copy['title'], 'description' => $copy['description'], 'url' => url('/' . $seoSlug)],
            'structuredSchemas' => [
                RemasterContent::faqSchema($copy['faq']),
                ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => Locale::current() === 'en' ? 'Home' : 'Головна', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $copy['game'], 'item' => url('/' . $seoSlug)],
                ]],
            ],
        ]));
    });
}

foreach ([
    'minecraft' => 'minecraft-servers-ukraine',
    'minecraft-server' => 'minecraft-servers-ukraine',
    'gmod' => 'garrys-mod-server-ukraine',
    'garrys-mod' => 'garrys-mod-server-ukraine',
    'dayz' => 'dayz-stalker-rp-ukraine',
] as $alias => $target) {
    $router->get('/' . $alias, static fn (): Response => Response::redirect(path_url('/' . $target), 301));
}

$router->get('/', static fn (): Response => $render('home', 'home', [
    'title' => Locale::current() === 'en' ? 'KRAI NETWORK — Ukrainian gaming servers & community' : 'KRAI NETWORK — українські ігрові сервери та спільнота',
    'description' => Locale::current() === 'en' ? 'Find your world at KRAI NETWORK: Minecraft Anarchy Plus, KRAI CITY DarkRP and KRAI ZONE STALKER RP. Server status, connection help and community news.' : 'Знайди свій світ у KRAI NETWORK: Minecraft Анархія Plus, KRAI CITY DarkRP і KRAI ZONE STALKER RP. Статус серверів, підключення та новини спільноти.',
    'canonicalPath' => '/', 'pageSlug' => 'home',
    'shareImage' => rtrim((string) \Broken\Core\Config::get('app.url'), '/') . asset('assets/img/atlas/landscape-share.jpg'),
    'shareImageAlt' => Locale::current() === 'en' ? 'Panorama of KRAI’s game worlds' : 'Панорама ігрових світів KRAI',
    'servers' => MonitoringService::getServers(), 'plannedServers' => NetworkData::plannedServers(),
    'structuredType' => 'WebSite', 'structuredData' => ['name' => 'KRAI NETWORK', 'url' => url('/')],
]));
