<?php

declare(strict_types=1);

use Broken\Core\AdminStore;
use Broken\Core\Locale;
use Broken\Core\Request;
use Broken\Core\Response;
use Broken\Core\Router;
use Broken\Core\View;

$render = static function (string $view, string $page, array $data = []): Response {
    $defaults = (array) t('pages.' . $page, []);
    return Response::html(View::render($view, $data + $defaults + [
        'canonicalPath' => '/' . ($page === 'home' ? '' : $page), 'pageSlug' => $page,
    ]));
};

$router = new Router();

// Route groups are loaded in registration order. Group files share this scope:
// closures defined here ($render) and shared variables ($router) stay in this file.
require __DIR__ . '/routes/seo-landings.php';
require __DIR__ . '/routes/careers.php';
require __DIR__ . '/routes/public.php';
require __DIR__ . '/routes/auth.php';
require __DIR__ . '/routes/profile.php';
require __DIR__ . '/routes/support.php';
require __DIR__ . '/routes/admin.php';
require __DIR__ . '/routes/admin-api.php';
require __DIR__ . '/routes/api.php';
require __DIR__ . '/routes/system.php';

return $router;
