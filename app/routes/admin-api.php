<?php

declare(strict_types=1);

use Broken\Core\Audit;
use Broken\Core\Auth;
use Broken\Core\AdminStore;
use Broken\Core\Database;
use Broken\Core\Logger;
use Broken\Core\MediaLibrary;
use Broken\Core\Request;
use Broken\Core\Response;
use Broken\Core\Rbac;
use Broken\Core\Security;
use Broken\Core\ValidationException;
use Broken\Services\DashboardService;
use Broken\Services\FulfillmentService;
use Broken\Services\GameServerService;
use Broken\Services\GameService;
use Broken\Services\NewsService;
use Broken\Services\OrderService;
use Broken\Services\PageService;
use Broken\Services\PartnerService;
use Broken\Services\PaymentService;
use Broken\Services\SettingsService;
use Broken\Services\StoreService;
use Broken\Services\UserAdminService;

/*
 * JSON admin API for the new admin frontend. Session-based auth like the
 * legacy panel; mutations require the CSRF token (header X-CSRF-Token or
 * body _token). Every response is {data: …} / {data: …, meta: …} or
 * {error: {code, message, fields?}}.
 */

$apiForbidden = static function (string $code, string $message, int $status): Response {
    return Response::json(['error' => ['code' => $code, 'message' => $message]], $status);
};

$actorId = static fn (): int => (int) (Auth::user()['id'] ?? 0);

/** @return Response|null null = allowed */
$apiGate = static function (Request $request) use ($apiForbidden): ?Response {
    if (!Auth::check()) {
        return $apiForbidden('unauthenticated', 'Увійди, щоб працювати з адмін-панеллю.', 401);
    }
    if (!Auth::canAccessAdmin($request->ip())) {
        Logger::info('admin.api_access_denied', ['user_id' => Auth::user()['id'] ?? null, 'ip' => $request->ip()]);
        return $apiForbidden('forbidden', 'Обліковий запис або мережа не мають дозволу.', 403);
    }
    $userId = (int) (Auth::user()['id'] ?? 0);
    $twoFactor = (array) AdminStore::json('admin.2fa.' . $userId, []);
    if (!empty($twoFactor['enabled']) && (int) ($_SESSION['admin_2fa_verified_user_id'] ?? 0) !== $userId) {
        return $apiForbidden('2fa_required', 'Підтвердь код 2FA, щоб продовжити.', 403);
    }
    return null;
};

$requirePermission = static function (Request $request, string $permission) use ($apiGate, $apiForbidden): ?Response {
    $denied = $apiGate($request);
    if ($denied !== null) {
        return $denied;
    }
    if (!Auth::can($permission)) {
        return $apiForbidden('permission_denied', 'Твоя роль не має дозволу на цю дію.', 403);
    }
    return null;
};

$verifyMutation = static function (Request $request) use ($apiForbidden): ?Response {
    $token = $request->header('X-CSRF-Token');
    if ($token === '') {
        $token = (string) ($request->input('_token') ?? '');
    }
    if (!Security::verifyCsrf($token) || !Security::rateLimit('admin-api-write', 240, 300)) {
        return $apiForbidden('csrf_or_rate_limit', 'Запит відхилено. Онови сторінку та спробуй ще раз.', 419);
    }
    return null;
};

$handle = static function (callable $handler) use ($apiForbidden): Closure {
    return static function (Request $request, array $params = []) use ($handler, $apiForbidden): Response {
        try {
            return $handler($request, $params);
        } catch (ValidationException $exception) {
            return Response::json(['error' => ['code' => 'validation_failed', 'message' => $exception->getMessage(), 'fields' => $exception->errors]], 422);
        } catch (Throwable $exception) {
            Logger::error('admin.api', ['message' => $exception->getMessage(), 'path' => $request->path()]);
            return $apiForbidden('server_error', 'Внутрішня помилка. Деталі в storage/logs/app.log.', 500);
        }
    };
};

$guard = static function (Request $request, string $permission, bool $mutation) use ($requirePermission, $verifyMutation): ?Response {
    $denied = $requirePermission($request, $permission);
    if ($denied !== null) {
        return $denied;
    }
    return $mutation ? $verifyMutation($request) : null;
};

$userId = static fn (array $params): int => (int) ($params['id'] ?? 0);

// ============================================================ meta / schema

$router->get('/admin/api', $handle(static function (Request $request) use ($apiGate): Response {
    $denied = $apiGate($request);
    if ($denied !== null) {
        return $denied;
    }
    $role = Auth::adminRole() ?? 'admin';
    $permissions = Rbac::rolePermissions($role);
    return Response::json(['data' => [
        'role' => $role,
        'role_label' => Rbac::roleLabel($role),
        'permissions' => $permissions,
        'csrf_token' => Security::csrfToken(),
        'sections' => [
            ['id' => 'dashboard', 'label' => 'Головна', 'permission' => 'dashboard.view'],
            ['id' => 'content', 'label' => 'Контент', 'permission' => 'news.view'],
            ['id' => 'network', 'label' => 'Ігрова мережа', 'permission' => 'servers.view'],
            ['id' => 'partners', 'label' => 'Партнери', 'permission' => 'partners.view'],
            ['id' => 'store', 'label' => 'Магазин', 'permission' => 'products.view'],
            ['id' => 'users', 'label' => 'Користувачі', 'permission' => 'users.view'],
            ['id' => 'support', 'label' => 'Підтримка', 'permission' => 'support.manage'],
            ['id' => 'system', 'label' => 'Система', 'permission' => 'settings.manage'],
        ],
    ]]);
}));

// ============================================================== dashboard

$router->get('/admin/api/dashboard', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'dashboard.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => DashboardService::aggregate()]);
}));

// ================================================================== games

$router->get('/admin/api/games', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'games.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = GameService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->get('/admin/api/games/options', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'servers.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameService::options()]);
}));

$router->post('/admin/api/games', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'games.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameService::create($request->json(), $request, $actorId())], 201);
}));

$router->get('/admin/api/games/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'games.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameService::find((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/games/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'games.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameService::update((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

foreach ([['enable', true], ['disable', false]] as [$action, $enabled]) {
    $router->post("/admin/api/games/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $enabled): Response {
        $denied = $guard($request, 'games.manage', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => GameService::setEnabled((int) ($params['id'] ?? 0), $enabled, $request, $actorId())]);
    }));
}

foreach ([['archive', true], ['restore', false]] as [$action, $archived]) {
    $router->post("/admin/api/games/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $archived): Response {
        $denied = $guard($request, 'games.manage', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => GameService::setArchived((int) ($params['id'] ?? 0), $archived, $request, $actorId())]);
    }));
}

$router->post('/admin/api/games/reorder', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'games.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    GameService::reorder(\Broken\Core\Validator::intList($request->input('ids', []), 1, 9999999999, 100, 'ids'), $request, $actorId());
    return Response::json(['ok' => true]);
}));

// ================================================================ servers

$router->get('/admin/api/servers', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'servers.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = GameServerService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->post('/admin/api/servers', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'servers.create', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameServerService::create($request->json(), $request, $actorId())], 201);
}));

$router->get('/admin/api/servers/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'servers.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameServerService::find((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/servers/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'servers.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => GameServerService::update((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$serverFlags = [
    'show' => ['servers.edit', 'visible', true],
    'hide' => ['servers.edit', 'visible', false],
    'feature' => ['servers.edit', 'featured', true],
    'unfeature' => ['servers.edit', 'featured', false],
    'maintenance-on' => ['servers.maintenance', 'maintenance_mode', true],
    'maintenance-off' => ['servers.maintenance', 'maintenance_mode', false],
];
foreach ($serverFlags as $action => [$permission, $flag, $value]) {
    $router->post("/admin/api/servers/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $permission, $flag, $value): Response {
        $denied = $guard($request, $permission, true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => GameServerService::setFlag((int) ($params['id'] ?? 0), $flag, $value, $request, $actorId())]);
    }));
}

foreach ([['archive', true], ['restore', false]] as [$action, $archived]) {
    $router->post("/admin/api/servers/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $archived): Response {
        $denied = $guard($request, 'servers.archive', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => GameServerService::setArchived((int) ($params['id'] ?? 0), $archived, $request, $actorId())]);
    }));
}

$router->post('/admin/api/servers/reorder', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'servers.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    GameServerService::reorder(\Broken\Core\Validator::intList($request->input('ids', []), 1, 9999999999, 200, 'ids'), $request, $actorId());
    return Response::json(['ok' => true]);
}));

$router->get('/admin/api/monitoring', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'monitoring.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $servers = Database::all(
        'SELECT gs.id, gs.slug, gs.name, gs.release_status, gs.maintenance_mode, sm.online, sm.current_players, sm.max_players,
                sm.ping, sm.current_map, sm.queried_at, sm.failure_count, sm.last_online_at, sm.last_error
         FROM game_servers gs LEFT JOIN server_monitoring sm ON sm.server_id = gs.id
         WHERE gs.archived_at IS NULL ORDER BY gs.sort_order LIMIT 200',
    );
    return Response::json(['data' => $servers]);
}));

// =============================================================== partners

$router->get('/admin/api/partners', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'partners.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = PartnerService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->post('/admin/api/partners', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.create', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::create($request->json(), $request, $actorId())], 201);
}));

$router->get('/admin/api/partners/tiers', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'partners.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::tiers()]);
}));

$router->post('/admin/api/partners/tiers', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.manage_tier', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::createTier($request->json(), $request, $actorId())], 201);
}));

$router->patch('/admin/api/partners/tiers/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.manage_tier', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::updateTier((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->delete('/admin/api/partners/tiers/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.manage_tier', true);
    if ($denied !== null) {
        return $denied;
    }
    PartnerService::deleteTier((int) ($params['id'] ?? 0), $request, $actorId());
    return Response::json(['ok' => true]);
}));

$router->get('/admin/api/partners/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'partners.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::find((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/partners/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::update((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->post('/admin/api/partners/{id}/tier', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    $tierId = $request->input('tier_id');
    return Response::json(['data' => PartnerService::setTier((int) ($params['id'] ?? 0), $tierId === null || $tierId === '' ? null : (int) $tierId, $request, $actorId())]);
}));

$partnerFlags = [
    'show' => ['visible', true], 'hide' => ['visible', false],
    'feature' => ['featured', true], 'unfeature' => ['featured', false],
    'verify' => ['verified', true], 'unverify' => ['verified', false],
];
foreach ($partnerFlags as $action => [$flag, $value]) {
    $router->post("/admin/api/partners/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $flag, $value): Response {
        $denied = $guard($request, 'partners.edit', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => PartnerService::setFlag((int) ($params['id'] ?? 0), $flag, $value, $request, $actorId())]);
    }));
}

foreach ([['archive', true], ['restore', false]] as [$action, $archived]) {
    $router->post("/admin/api/partners/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $archived): Response {
        $denied = $guard($request, 'partners.edit', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => PartnerService::setArchived((int) ($params['id'] ?? 0), $archived, $request, $actorId())]);
    }));
}

$router->post('/admin/api/partners/reorder', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    PartnerService::reorder(\Broken\Core\Validator::intList($request->input('ids', []), 1, 9999999999, 200, 'ids'), $request, $actorId());
    return Response::json(['ok' => true]);
}));

$router->get('/admin/api/partner-applications', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'partners.applications', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = PartnerService::applications($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->get('/admin/api/partner-applications/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'partners.applications', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::findApplication((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/partner-applications/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'partners.applications', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PartnerService::updateApplication((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

// ==================================================================== news

$router->get('/admin/api/news', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'news.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = NewsService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->post('/admin/api/news', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.create', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::create($request->json(), $request, $actorId())], 201);
}));

$router->get('/admin/api/news/categories', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'news.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::categories()]);
}));

$router->post('/admin/api/news/categories', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::saveCategory(null, $request->json(), $request, $actorId())], 201);
}));

$router->patch('/admin/api/news/categories/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::saveCategory((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->get('/admin/api/news/tags', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'news.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::tags()]);
}));

$router->get('/admin/api/news/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'news.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::find((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/news/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::update((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->patch('/admin/api/news/{id}/autosave', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::autosave((int) ($params['id'] ?? 0), $request->json(), $actorId())]);
}));

$router->post('/admin/api/news/{id}/publish', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.publish', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::publish((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->post('/admin/api/news/{id}/unpublish', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.publish', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::unpublish((int) ($params['id'] ?? 0), $request, $actorId())]);
}));

foreach ([['archive', true], ['restore', false]] as [$action, $archived]) {
    $router->post("/admin/api/news/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $archived): Response {
        $denied = $guard($request, 'news.archive', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => NewsService::setArchived((int) ($params['id'] ?? 0), $archived, $request, $actorId())]);
    }));
}

$router->get('/admin/api/news/{id}/revisions', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'news.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::revisions((int) ($params['id'] ?? 0))]);
}));

$router->post('/admin/api/news/{id}/revisions/{number}/restore', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'news.edit', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => NewsService::restoreRevision((int) ($params['id'] ?? 0), (int) ($params['number'] ?? 0), $request, $actorId())]);
}));

foreach ([['feature', 'featured', true], ['unfeature', 'featured', false], ['pin', 'pinned', true], ['unpin', 'pinned', false]] as [$action, $flag, $value]) {
    $router->post("/admin/api/news/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $flag, $value): Response {
        $denied = $guard($request, 'news.edit', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => NewsService::setFlag((int) ($params['id'] ?? 0), $flag, $value, $request, $actorId())]);
    }));
}

$router->post('/admin/api/news/bulk', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $action = $request->string('action');
    $ids = \Broken\Core\Validator::intList($request->input('ids', []), 1, 9999999999, 100, 'ids');
    $permission = match ($action) {
        'publish' => 'news.publish',
        'archive' => 'news.archive',
        'draft', 'feature', 'unfeature', 'pin', 'unpin', 'category' => 'news.edit',
        default => null,
    };
    if ($permission === null || $ids === []) {
        return $apiForbidden('invalid_action', 'Невідома дія або порожній список.', 422);
    }
    $denied = $guard($request, $permission, true);
    if ($denied !== null) {
        return $denied;
    }
    $count = 0;
    foreach ($ids as $id) {
        try {
            match ($action) {
                'publish' => NewsService::publish($id, [], $request, $actorId()),
                'archive' => NewsService::setArchived($id, true, $request, $actorId()),
                'draft' => NewsService::unpublish($id, $request, $actorId()),
                'feature' => NewsService::setFlag($id, 'featured', true, $request, $actorId()),
                'unfeature' => NewsService::setFlag($id, 'featured', false, $request, $actorId()),
                'pin' => NewsService::setFlag($id, 'pinned', true, $request, $actorId()),
                'unpin' => NewsService::setFlag($id, 'pinned', false, $request, $actorId()),
                'category' => NewsService::update($id, ['category_id' => (int) $request->input('category_id', 0)], $request, $actorId()),
                default => null,
            };
            $count++;
        } catch (ValidationException) {
            // Row-level failures do not abort the bulk operation.
        }
    }
    return Response::json(['ok' => true, 'updated' => $count]);
}));

// ================================================================== media

$router->get('/admin/api/media', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'media.manage', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = MediaLibrary::search(['q' => $request->string('q'), 'page' => (int) $request->input('page', 1), 'limit' => (int) $request->input('limit', 24)]);
    return Response::json(['data' => $result['rows'], 'meta' => ['total' => $result['total'], 'page' => (int) $request->input('page', 1), 'limit' => (int) $request->input('limit', 24)]]);
}));

$router->post('/admin/api/media', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'media.upload', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => MediaLibrary::store($_FILES['image'] ?? null, $actorId())], 201);
}));

$router->patch('/admin/api/media/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'media.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    $body = $request->json();
    return Response::json(['data' => MediaLibrary::updateMeta((int) ($params['id'] ?? 0), (string) ($body['alt_text'] ?? ''), (string) ($body['title'] ?? ''))]);
}));

$router->get('/admin/api/media/{id}/references', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'media.manage', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => MediaLibrary::references((int) ($params['id'] ?? 0))]);
}));

$router->delete('/admin/api/media/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'media.delete', true);
    if ($denied !== null) {
        return $denied;
    }
    MediaLibrary::delete((int) ($params['id'] ?? 0));
    return Response::json(['ok' => true]);
}));

// ================================================================== pages

$router->get('/admin/api/pages', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'pages.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = PageService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->post('/admin/api/pages', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'pages.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PageService::create($request->json(), $request, $actorId())], 201);
}));

$router->get('/admin/api/pages/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'pages.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PageService::find((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/pages/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'pages.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PageService::update((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->post('/admin/api/pages/{id}/status', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'pages.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => PageService::setStatus((int) ($params['id'] ?? 0), $request->string('status'), $request, $actorId())]);
}));

// ================================================================== store

$router->get('/admin/api/store/categories', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'products.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => StoreService::categories()]);
}));

$router->post('/admin/api/store/categories', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'products.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => StoreService::saveCategory(null, $request->json(), $request, $actorId())], 201);
}));

$router->patch('/admin/api/store/categories/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'products.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => StoreService::saveCategory((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

$router->get('/admin/api/store/products', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'products.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = StoreService::products($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->post('/admin/api/store/products', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'products.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => StoreService::saveProduct(null, $request->json(), $request, $actorId())], 201);
}));

$router->get('/admin/api/store/products/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'products.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => StoreService::findProduct((int) ($params['id'] ?? 0))]);
}));

$router->patch('/admin/api/store/products/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'products.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => StoreService::saveProduct((int) ($params['id'] ?? 0), $request->json(), $request, $actorId())]);
}));

foreach ([['enable', 'is_active', true], ['disable', 'is_active', false], ['feature', 'featured', true], ['unfeature', 'featured', false]] as [$action, $flag, $value]) {
    $router->post("/admin/api/store/products/{id}/{$action}", $handle(static function (Request $request, array $params) use ($guard, $actorId, $flag, $value): Response {
        $denied = $guard($request, 'products.manage', true);
        if ($denied !== null) {
            return $denied;
        }
        return Response::json(['data' => StoreService::setProductFlag((int) ($params['id'] ?? 0), $flag, $value, $request, $actorId())]);
    }));
}

$router->post('/admin/api/store/products/reorder', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'products.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    StoreService::reorderProducts(\Broken\Core\Validator::intList($request->input('ids', []), 1, 9999999999, 200, 'ids'), $request, $actorId());
    return Response::json(['ok' => true]);
}));

// ================================================================= orders

$router->get('/admin/api/orders', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'orders.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = OrderService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->get('/admin/api/orders/{code}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'orders.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => OrderService::findByCode((string) ($params['code'] ?? ''))]);
}));

$router->patch('/admin/api/orders/{code}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'orders.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    $order = OrderService::findByCode((string) ($params['code'] ?? ''));
    return Response::json(['data' => OrderService::update((int) $order['id'], $request->json(), $request, $actorId())]);
}));

$router->post('/admin/api/orders/{code}/mark-paid', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'orders.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    $order = OrderService::findByCode((string) ($params['code'] ?? ''));
    $body = $request->json();
    return Response::json(['data' => OrderService::markPaid((int) $order['id'], 'manual', (string) ($body['transaction_id'] ?? null), (float) ($order['total'] ?? 0), $request, $actorId())]);
}));

$router->post('/admin/api/orders/{code}/refund', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'orders.refund', true);
    if ($denied !== null) {
        return $denied;
    }
    $order = OrderService::findByCode((string) ($params['code'] ?? ''));
    return Response::json(['data' => OrderService::refund((int) $order['id'], $request, $actorId())]);
}));

$router->post('/admin/api/orders/{code}/fulfill', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'orders.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    $order = OrderService::findByCode((string) ($params['code'] ?? ''));
    return Response::json(['data' => FulfillmentService::fulfillOrder((int) $order['id'], $request, $actorId())]);
}));

// ================================================================== users

$router->get('/admin/api/users', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'users.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $result = UserAdminService::list($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));

$router->get('/admin/api/users/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    $denied = $guard($request, 'users.view', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => UserAdminService::detail((int) ($params['id'] ?? 0))]);
}));

$router->post('/admin/api/users/{id}/ban', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'users.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    $isOwner = Auth::adminRole() === 'owner' ? 1 : 0;
    return Response::json(['data' => UserAdminService::ban((int) ($params['id'] ?? 0), mb_substr($request->string('reason'), 0, 255), $request, $actorId(), $isOwner)]);
}));

$router->post('/admin/api/users/{id}/unban', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'users.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => UserAdminService::unban((int) ($params['id'] ?? 0), $request, $actorId())]);
}));

$router->post('/admin/api/users/{id}/role', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'users.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    if (Auth::adminRole() !== 'owner') {
        return $apiForbidden('owner_only', 'Змінювати ролі може лише Owner.', 403);
    }
    return Response::json(['data' => UserAdminService::setRole((int) ($params['id'] ?? 0), $request->string('role'), $request, $actorId())]);
}));

$router->post('/admin/api/users/{id}/notes', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'users.notes', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => UserAdminService::addNote((int) ($params['id'] ?? 0), $request->string('note'), $request, $actorId())], 201);
}));

$router->post('/admin/api/users/{id}/revoke-sessions', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    $denied = $guard($request, 'users.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    UserAdminService::revokeSessions((int) ($params['id'] ?? 0), $request, $actorId());
    return Response::json(['ok' => true]);
}));

// ============================================================== rbac / audit

$router->get('/admin/api/roles', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'roles.manage', false);
    if ($denied !== null) {
        return $denied;
    }
    $roles = [];
    foreach (Rbac::roles() as $slug => $role) {
        $roles[] = ['slug' => $slug, 'label' => $role['label'], 'system' => $role['system'], 'permissions' => Rbac::rolePermissions($slug)];
    }
    return Response::json(['data' => ['roles' => $roles, 'permissions' => Rbac::permissions()]]);
}));

$router->put('/admin/api/roles', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'roles.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    if (Auth::adminRole() !== 'owner') {
        return $apiForbidden('owner_only', 'Змінювати матрицю дозволів може лише Owner.', 403);
    }
    Rbac::saveMatrix(is_array($request->input('permissions', [])) ? $request->input('permissions') : []);
    Audit::log('permissions.matrix_changed', 'rbac', null, null, ['roles' => array_keys(Rbac::matrix())], $request, $actorId());
    return Response::json(['data' => Rbac::matrix()]);
}));

$router->get('/admin/api/audit', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'audit.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $config = [
        'searchable' => ['a.event', 'u.username', 'a.ip_address'],
        'sortable' => ['created_at' => 'a.created_at', 'id' => 'a.id'],
        'default_sort' => 'id',
        'filters' => ['user_id' => 'a.user_id', 'entity_type' => 'a.entity_type', 'event' => 'a.event'],
        'date_column' => 'a.created_at',
    ];
    $query = \Broken\Core\ListQuery::from($request, $config);
    $parts = $query->compose($config);
    $base = 'FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id';
    $total = (int) (Database::one('SELECT COUNT(*) AS total ' . $base . $parts['where'], $parts['params'])['total'] ?? 0);
    $rows = Database::all('SELECT a.id, a.user_id, u.username, a.event, a.entity_type, a.entity_id, a.context_json, a.ip_address, a.created_at ' . $base . $parts['where'] . $parts['order'] . $parts['limit'], $parts['params']);
    foreach ($rows as &$row) {
        $row['context'] = json_decode((string) ($row['context_json'] ?? ''), true);
        unset($row['context_json']);
    }
    return Response::json(['data' => $rows, 'meta' => $query->meta($total)]);
}));

// ========================================================= settings / system

$router->get('/admin/api/settings', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'settings.manage', false);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => SettingsService::all()]);
}));

$router->put('/admin/api/settings', $handle(static function (Request $request) use ($guard, $actorId): Response {
    $denied = $guard($request, 'settings.manage', true);
    if ($denied !== null) {
        return $denied;
    }
    return Response::json(['data' => SettingsService::update($request->json(), $request, $actorId())]);
}));

$router->get('/admin/api/system/logs', $handle(static function (Request $request) use ($guard): Response {
    $denied = $guard($request, 'system.logs.view', false);
    if ($denied !== null) {
        return $denied;
    }
    $path = BASE_PATH . '/storage/logs/app.log';
    $lines = is_file($path) ? array_slice(file($path) ?: [], -200) : [];
    return Response::json(['data' => array_map('trim', array_reverse($lines))]);
}));

require __DIR__ . '/admin-careers.php';
