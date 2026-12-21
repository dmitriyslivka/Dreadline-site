<?php

declare(strict_types=1);

use Broken\Core\Locale;
use Broken\Core\Request;
use Broken\Core\Response;

require dirname(__DIR__) . '/app/bootstrap.php';

$request = Request::capture();

if (in_array($request->method(), ['GET', 'HEAD'], true)
    && ($request->path() === '/ru' || str_starts_with($request->path(), '/ru/'))) {
    $legacyPath = substr($request->path(), 3) ?: '/';
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    Response::redirect(path_url($legacyPath, 'uk') . ($query !== '' ? '?' . $query : ''), 301)->send();
}

[$locale, $cleanPath] = Locale::extract($request->path());
Locale::set($locale);

// Admin-managed redirects (stored in cms.redirects) run before routing.
// AdminStore falls back to an empty list when the database is unavailable.
$redirects = \Broken\Core\AdminStore::json('cms.redirects', []);
if (is_array($redirects) && $redirects !== []) {
    foreach ($redirects as $redirect) {
        if (!is_array($redirect)) {
            continue;
        }
        $from = '/' . trim((string) ($redirect['from'] ?? ''), '/');
        if ($from === '/' || ($cleanPath !== $from && '/' . trim($request->path(), '/') !== $from)) {
            continue;
        }
        $to = (string) ($redirect['to'] ?? '');
        if ($to === '') {
            continue;
        }
        $code = (int) ($redirect['code'] ?? 301) === 302 ? 302 : 301;
        Response::redirect(str_starts_with($to, 'http') ? $to : path_url($to), $code)->send();
    }
}

/** @var Broken\Core\Router $router */
$router = require BASE_PATH . '/app/routes.php';
$router->dispatch($request->withPath($cleanPath))->send();
