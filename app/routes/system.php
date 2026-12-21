<?php
declare(strict_types=1);
use Broken\Core\{AtlasSeo, Cache, Response};

$router->get(
    "/robots.txt",
    static fn(): Response => Response::raw(AtlasSeo::robots(), 200, [
        "Content-Type" => "text/plain; charset=UTF-8",
        "Cache-Control" => "no-cache",
    ]),
);
$router->get(
    "/sitemap.xml",
    static fn(): Response => Response::raw(
        Cache::remember("sitemap:v1", 60, static fn(): string => AtlasSeo::sitemapXml()),
        200,
        [
            "Content-Type" => "application/xml; charset=UTF-8",
            "Cache-Control" => "public, max-age=60",
        ],
    ),
);
