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
use Broken\Core\Rbac;
use Broken\Core\Security;
use Broken\Core\SteamOpenID;
use Broken\Core\TicketIntegration;
use Broken\Core\View;

$adminForbidden = static function (string $title = 'Доступ до адмін-панелі обмежено', string $description = 'Обліковий запис або мережа не мають дозволу на цю дію.', int $status = 403): Response {
    return Response::html(View::render('errors/roadmap-forbidden', [
        'title' => $title,
        'description' => $description,
        'canonicalPath' => '/admin',
        'pageSlug' => 'admin-forbidden',
        'indexable' => false,
    ]), $status);
};

$adminGate = static function (Request $request) use ($adminForbidden): ?Response {
    if (!Auth::check()) {
        return Response::redirect(path_url('/login') . '?next=' . rawurlencode($request->path()));
    }
    if (!Auth::canAccessAdmin($request->ip())) {
        Logger::info('admin.access_denied', [
            'user_id' => Auth::user()['id'] ?? null,
            'ip' => $request->ip(),
        ]);
        return $adminForbidden();
    }
    if (!str_starts_with($request->path(), '/admin/security')) {
        $userId = (int) (Auth::user()['id'] ?? 0);
        $twoFactor = (array) AdminStore::json('admin.2fa.' . $userId, []);
        if (!empty($twoFactor['enabled']) && (int) ($_SESSION['admin_2fa_verified_user_id'] ?? 0) !== $userId) {
            return Response::redirect(path_url('/admin/security') . '?verify=1');
        }
    }
    return null;
};

$adminAudit = static function (Request $request, string $event, array $context = []): void {
    try {
        Database::execute(
            'INSERT INTO audit_logs (user_id, event, context_json, ip_address, created_at) VALUES (:user_id, :event, :context_json, :ip_address, NOW())',
            [
                'user_id' => Auth::user()['id'] ?? null,
                'event' => mb_substr($event, 0, 100),
                'context_json' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'ip_address' => $request->ip(),
            ],
        );
    } catch (Throwable $exception) {
        Logger::error('admin.audit_write', ['message' => $exception->getMessage(), 'event' => $event]);
    }
};

$roleLabels = [
    'player' => 'Гравець',
    'owner' => 'Owner',
    'admin' => 'Адміністратор',
    'content_editor' => 'Редактор контенту',
    'content_manager' => 'Контент-менеджер',
    'smm_manager' => 'SMM-менеджер',
    'moderator' => 'Модератор',
    'developer' => 'Розробник',
    'partner_manager' => 'Партнер-менеджер',
    'monitoring_operator' => 'Оператор моніторингу',
    'support' => 'Підтримка',
    'store_manager' => 'Менеджер магазину',
    'auditor' => 'Аудитор',
];

$router->get('/admin', static function (Request $request) use ($adminGate): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }

    try {
        $stats = [
            'users' => (int) (Database::one('SELECT COUNT(*) AS total FROM users')['total'] ?? 0),
            'tickets' => (int) (Database::one("SELECT COUNT(*) AS total FROM support_tickets WHERE status NOT IN ('closed', 'resolved')")['total'] ?? 0),
            'orders' => (int) (Database::one("SELECT COUNT(*) AS total FROM orders WHERE status IN ('pending', 'pending_ticket')")['total'] ?? 0),
            'servers' => (int) (Database::one('SELECT COUNT(*) AS total FROM game_servers WHERE visible = 1 AND archived_at IS NULL')['total'] ?? 0),
        ];
        $tickets = Database::all('SELECT public_code, subject, status, created_at FROM support_tickets ORDER BY updated_at DESC LIMIT 8');
        $orders = Database::all('SELECT public_code, product_name, status, created_at FROM orders ORDER BY updated_at DESC LIMIT 8');
    } catch (Throwable $exception) {
        Logger::error('admin.dashboard', ['message' => $exception->getMessage()]);
        return Response::html(View::render('errors/roadmap-forbidden', [
            'title' => 'Адмін-панель тимчасово недоступна',
            'description' => 'Не вдалося безпечно завантажити дані панелі.',
            'canonicalPath' => '/admin',
            'pageSlug' => 'admin-error',
            'indexable' => false,
        ]), 503);
    }

    return Response::html(View::render('admin', [
        'title' => 'Адмін-панель',
        'description' => 'Керування KRAI NETWORK та службовими даними.',
        'canonicalPath' => '/admin',
        'pageSlug' => 'admin',
        'indexable' => false,
        'stats' => $stats,
        'tickets' => $tickets,
        'orders' => $orders,
        'adminRole' => Auth::adminRole() ?? 'admin',
        'adminAllowedIps' => Security::adminAllowedIps(),
    ]));
});

$router->get('/admin/users', static function (Request $request) use ($adminGate, $adminForbidden, $roleLabels): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    if (!Auth::can('users.view')) {
        return $adminForbidden('Перегляд користувачів недоступний', 'Твоя роль не має дозволу на перегляд акаунтів.');
    }
    $search = mb_substr($request->string('q'), 0, 80);
    $params = [];
    $sql = 'SELECT id, discord_id, username, email, minecraft_nickname, role, status, last_login_at FROM users';
    if ($search !== '') {
        $sql .= ' WHERE username LIKE :search OR email LIKE :search OR discord_id LIKE :search';
        $params['search'] = '%' . $search . '%';
    }
    $sql .= ' ORDER BY id DESC LIMIT 100';
    try {
        $users = Database::all($sql, $params);
    } catch (Throwable $exception) {
        Logger::error('admin.users_list', ['message' => $exception->getMessage()]);
        return $adminForbidden('Користувачі тимчасово недоступні', 'Не вдалося безпечно завантажити список акаунтів.', 503);
    }
    return Response::html(View::render('admin-users', [
        'title' => 'Користувачі та ролі',
        'description' => 'Керування доступом до KRAI NETWORK.',
        'canonicalPath' => '/admin/users',
        'pageSlug' => 'admin-users',
        'indexable' => false,
        'adminSection' => 'users',
        'users' => $users,
        'search' => $search,
        'roleLabels' => $roleLabels,
    ]));
});

$router->get('/admin/users/{id}', static function (Request $request, array $params) use ($adminGate, $adminForbidden, $roleLabels): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    if (!Auth::can('users.view')) {
        return $adminForbidden('Перегляд користувача недоступний', 'Твоя роль не має дозволу на перегляд акаунтів.');
    }
    $id = (int) ($params['id'] ?? 0);
    if ($id < 1) {
        return $adminForbidden('Користувача не знайдено', 'Перевір адресу сторінки.', 404);
    }
    try {
        $user = Database::one('SELECT id, discord_id, username, email, minecraft_nickname, role, status, status_reason, created_at, last_login_at FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
    } catch (Throwable $exception) {
        Logger::error('admin.user_view', ['message' => $exception->getMessage(), 'user_id' => $id]);
        return $adminForbidden('Користувач тимчасово недоступний', 'Не вдалося завантажити дані акаунта.', 503);
    }
    if ($user === null) {
        return $adminForbidden('Користувача не знайдено', 'Перевір адресу сторінки.', 404);
    }
    return Response::html(View::render('admin-user', [
        'title' => 'Користувач ' . $user['username'],
        'description' => 'Керування роллю користувача.',
        'canonicalPath' => '/admin/users/' . $id,
        'pageSlug' => 'admin-user',
        'indexable' => false,
        'adminSection' => 'users',
        'user' => $user,
        'roleLabels' => $roleLabels,
        'canManageUsers' => Auth::can('users.manage'),
        'currentUserId' => (int) (Auth::user()['id'] ?? 0),
    ]));
});

$router->post('/admin/users/{id}/role', static function (Request $request, array $params) use ($adminGate, $adminForbidden, $adminAudit, $roleLabels): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    $id = (int) ($params['id'] ?? 0);
    if (!Auth::can('users.manage') || Auth::adminRole() !== 'owner') {
        return $adminForbidden('Керування ролями недоступне', 'Змінювати ролі може лише Owner.');
    }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-role-update', 20, 300)) {
        flash('error', 'Запит відхилено. Онови сторінку та спробуй ще раз.');
        return Response::redirect(path_url('/admin/users/' . $id));
    }
    $role = $request->string('role');
    if (!array_key_exists($role, $roleLabels) || $id < 1) {
        flash('error', 'Недійсна роль.');
        return Response::redirect(path_url('/admin/users/' . $id));
    }
    try {
        $target = Database::one('SELECT id, username, discord_id, role FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($target === null) {
            return $adminForbidden('Користувача не знайдено', 'Перевір адресу сторінки.', 404);
        }
        if ((string) ($target['discord_id'] ?? '') === trim((string) Config::get('admin.owner_discord_id', ''))) {
            flash('error', 'Роль власника захищена і не може бути змінена з панелі.');
            return Response::redirect(path_url('/admin/users/' . $id));
        }
        Database::execute('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id', ['role' => $role, 'id' => $id]);
        $adminAudit($request, 'user.role_changed', ['target_user_id' => $id, 'target_username' => $target['username'], 'from' => $target['role'], 'to' => $role]);
        flash('success', 'Роль користувача оновлено.');
    } catch (Throwable $exception) {
        Logger::error('admin.user_role', ['message' => $exception->getMessage(), 'user_id' => $id]);
        flash('error', 'Не вдалося оновити роль.');
    }
    return Response::redirect(path_url('/admin/users/' . $id));
});

$router->get('/admin/roles', static function (Request $request) use ($adminGate, $adminForbidden, $roleLabels): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    if (!Auth::can('roles.manage') || Auth::adminRole() !== 'owner') {
        return $adminForbidden('Керування дозволами недоступне', 'Змінювати матрицю дозволів може лише Owner.');
    }
    $permissionLabels = [
        'dashboard.view' => 'Огляд',
        'users.view' => 'Користувачі',
        'users.manage' => 'Зміна ролей',
        'content.manage' => 'Контент',
        'servers.view' => 'Сервери',
        'servers.manage' => 'Керування серверами',
        'support.manage' => 'Тікети',
        'store.manage' => 'Магазин',
        'roles.manage' => 'Ролі та дозволи',
        'security.manage' => 'Безпека',
        'media.manage' => 'Медіа',
        'audit.view' => 'Аудит',
    ];
    return Response::html(View::render('admin-roles', [
        'title' => 'Ролі та дозволи',
        'description' => 'Матриця доступу адміністративної панелі.',
        'canonicalPath' => '/admin/roles',
        'pageSlug' => 'admin-roles',
        'indexable' => false,
        'adminSection' => 'roles',
        'roleLabels' => $roleLabels,
        'permissionMap' => Auth::permissionMap(),
        'permissionLabels' => $permissionLabels,
        'permissionShort' => ['dashboard.view' => 'Огляд', 'users.view' => 'Users', 'users.manage' => 'Role', 'roles.manage' => 'RBAC', 'content.manage' => 'CMS', 'servers.view' => 'Read', 'servers.manage' => 'Edit', 'support.manage' => 'Tickets', 'store.manage' => 'Store', 'security.manage' => '2FA', 'media.manage' => 'Media', 'audit.view' => 'Audit'],
    ]));
});

$router->post('/admin/roles', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    if (Auth::adminRole() !== 'owner') {
        return $adminForbidden('Керування дозволами недоступне', 'Змінювати матрицю дозволів може лише Owner.');
    }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-permission-update', 10, 300)) {
        flash('error', 'Запит відхилено. Онови сторінку та спробуй ще раз.');
        return Response::redirect(path_url('/admin/roles'));
    }
    $allowedRoles = ['admin', 'content_editor', 'monitoring_operator', 'support', 'store_manager', 'auditor'];
    $submitted = $request->input('permissions', []);
    $matrix = [];
    foreach ($allowedRoles as $role) {
        $values = is_array($submitted) && is_array($submitted[$role] ?? null) ? $submitted[$role] : [];
        $matrix[$role] = array_values(array_map('strval', $values));
    }
    try {
        // Persist through the shared RBAC registry (settings rbac.permissions).
        Rbac::saveMatrix($matrix);
        $adminAudit($request, 'permissions.matrix_changed', ['roles' => array_keys($matrix)]);
        flash('success', 'Матрицю дозволів збережено.');
    } catch (Throwable $exception) {
        Logger::error('admin.permission_update', ['message' => $exception->getMessage()]);
        flash('error', 'Не вдалося зберегти матрицю дозволів.');
    }
    return Response::redirect(path_url('/admin/roles'));
});

$router->get('/admin/servers', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('servers.view')) { return $adminForbidden('Сервери недоступні', 'Твоя роль не має дозволу на перегляд серверів.'); }
    try { $servers = Database::all('SELECT id, slug, game, mode, name, address, port, is_active, updated_at FROM server_catalog ORDER BY id DESC LIMIT 200'); }
    catch (Throwable $exception) { Logger::error('admin.servers_list', ['message' => $exception->getMessage()]); return $adminForbidden('Сервери тимчасово недоступні', 'Не вдалося завантажити каталог серверів.', 503); }
    return Response::html(View::render('admin-servers', ['title' => 'Сервери', 'description' => 'Керування каталогом серверів і доступом до моніторингу.', 'canonicalPath' => '/admin/servers', 'pageSlug' => 'admin-servers', 'indexable' => false, 'adminSection' => 'servers', 'servers' => $servers, 'canManageServers' => Auth::can('servers.manage')]));
});

$router->get('/admin/servers/new', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('servers.manage')) { return $adminForbidden('Керування серверами недоступне', 'Твоя роль не має дозволу на зміну серверів.'); }
    return Response::html(View::render('admin-server', ['title' => 'Новий сервер', 'description' => 'Додати сервер до каталогу KRAI NETWORK.', 'canonicalPath' => '/admin/servers/new', 'pageSlug' => 'admin-server-new', 'indexable' => false, 'adminSection' => 'servers', 'server' => ['id' => 0, 'port' => 25565, 'is_active' => 1]]));
});

$router->get('/admin/servers/{id}', static function (Request $request, array $params) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('servers.view')) { return $adminForbidden('Сервер недоступний', 'Твоя роль не має дозволу на перегляд серверів.'); }
    $id = (int) ($params['id'] ?? 0);
    try { $server = Database::one('SELECT id, slug, game, mode, name, address, port, is_active FROM server_catalog WHERE id = :id LIMIT 1', ['id' => $id]); }
    catch (Throwable $exception) { Logger::error('admin.server_view', ['message' => $exception->getMessage(), 'server_id' => $id]); return $adminForbidden('Сервер тимчасово недоступний', 'Не вдалося завантажити дані сервера.', 503); }
    if ($server === null) { return $adminForbidden('Сервер не знайдено', 'Перевір адресу сторінки.', 404); }
    return Response::html(View::render('admin-server', ['title' => 'Редагування сервера', 'description' => 'Керування сервером KRAI NETWORK.', 'canonicalPath' => '/admin/servers/' . $id, 'pageSlug' => 'admin-server', 'indexable' => false, 'adminSection' => 'servers', 'server' => $server]));
});

$adminServerSave = static function (Request $request, ?int $id) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('servers.manage')) { return $adminForbidden('Керування серверами недоступне', 'Твоя роль не має дозволу на зміну серверів.'); }
    $redirect = $id ? path_url('/admin/servers/' . $id) : path_url('/admin/servers/new');
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-server-save', 20, 300)) { flash('error', 'Запит відхилено. Онови сторінку та спробуй ще раз.'); return Response::redirect($redirect); }
    $slug = strtolower($request->string('slug')); $game = mb_substr($request->string('game'), 0, 40); $mode = mb_substr($request->string('mode'), 0, 80); $name = mb_substr($request->string('name'), 0, 120); $address = mb_substr($request->string('address'), 0, 255); $port = (int) $request->input('port', 25565); $active = $request->input('is_active') ? 1 : 0;
    if (!preg_match('/^[a-z0-9][a-z0-9-]{1,99}$/', $slug) || $game === '' || $mode === '' || $name === '' || $address === '' || $port < 1 || $port > 65535) { flash('error', 'Перевір поля сервера.'); return Response::redirect($redirect); }
    try {
        if ($id) { Database::execute('UPDATE server_catalog SET slug = :slug, game = :game, mode = :mode, name = :name, address = :address, port = :port, is_active = :is_active, updated_at = NOW() WHERE id = :id', ['slug' => $slug, 'game' => $game, 'mode' => $mode, 'name' => $name, 'address' => $address, 'port' => $port, 'is_active' => $active, 'id' => $id]); }
        else { Database::execute('INSERT INTO server_catalog (slug, game, mode, name, address, port, is_active, metadata_json, created_at, updated_at) VALUES (:slug, :game, :mode, :name, :address, :port, :active, NULL, NOW(), NOW())', compact('slug', 'game', 'mode', 'name', 'address', 'port', 'active')); $id = Database::lastInsertId(); }
        $adminAudit($request, $id ? 'server.updated' : 'server.created', ['server_id' => $id, 'slug' => $slug]); flash('success', 'Сервер збережено.');
    } catch (Throwable $exception) { Logger::error('admin.server_save', ['message' => $exception->getMessage(), 'server_id' => $id]); flash('error', 'Не вдалося зберегти сервер. Перевір, чи slug не зайнятий.'); }
    return Response::redirect($id ? path_url('/admin/servers/' . $id) : path_url('/admin/servers'));
};

$router->post('/admin/servers', static function (Request $request) use ($adminServerSave): Response { return $adminServerSave($request, null); });

$router->post('/admin/servers/{id}', static function (Request $request, array $params) use ($adminServerSave): Response { return $adminServerSave($request, (int) ($params['id'] ?? 0)); });

$router->get('/admin/monitoring', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('servers.view')) { return $adminForbidden('Моніторинг недоступний', 'Твоя роль не має дозволу на перегляд моніторингу.'); }
    try { $monitoring = MonitoringService::getGlobalStats(); }
    catch (Throwable $exception) { Logger::error('admin.monitoring', ['message' => $exception->getMessage()]); return $adminForbidden('Моніторинг тимчасово недоступний', 'Не вдалося завантажити live-стани.', 503); }
    return Response::html(View::render('admin-monitoring', ['title' => 'Моніторинг', 'description' => 'Службовий перегляд live-станів мережі.', 'canonicalPath' => '/admin/monitoring', 'pageSlug' => 'admin-monitoring', 'indexable' => false, 'adminSection' => 'servers', 'monitoring' => $monitoring]));
});

$router->get('/admin/tickets', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('support.manage')) { return $adminForbidden('Тікети недоступні', 'Твоя роль не має дозволу на підтримку.'); }
    try { $tickets = Database::all('SELECT t.public_code, t.subject, t.status, t.source, t.updated_at, u.username FROM support_tickets t LEFT JOIN users u ON u.id = t.user_id ORDER BY t.updated_at DESC LIMIT 200'); }
    catch (Throwable $exception) { Logger::error('admin.tickets_list', ['message' => $exception->getMessage()]); return $adminForbidden('Тікети тимчасово недоступні', 'Не вдалося завантажити звернення.', 503); }
    return Response::html(View::render('admin-tickets', ['title' => 'Тікети', 'description' => 'Обробка звернень користувачів.', 'canonicalPath' => '/admin/tickets', 'pageSlug' => 'admin-tickets', 'indexable' => false, 'adminSection' => 'tickets', 'tickets' => $tickets]));
});

$router->get('/admin/tickets/{code}', static function (Request $request, array $params) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) { return $denied; }
    if (!Auth::can('support.manage')) { return $adminForbidden('Тікет недоступний', 'Твоя роль не має дозволу на підтримку.'); }
    $code = $request->string('code', (string) ($params['code'] ?? ''));
    try { $ticket = Database::one('SELECT t.id, t.public_code, t.subject, t.message, t.status, t.source, t.created_at, u.username FROM support_tickets t LEFT JOIN users u ON u.id = t.user_id WHERE t.public_code = :code LIMIT 1', ['code' => $code]); $messages = $ticket ? Database::all('SELECT author_name, body, source, created_at FROM ticket_messages WHERE ticket_id = :ticket_id ORDER BY id ASC', ['ticket_id' => $ticket['id']]) : []; }
    catch (Throwable $exception) { Logger::error('admin.ticket_view', ['message' => $exception->getMessage()]); return $adminForbidden('Тікет тимчасово недоступний', 'Не вдалося завантажити звернення.', 503); }
    if ($ticket === null) { return $adminForbidden('Тікет не знайдено', 'Перевір код звернення.', 404); }
    return Response::html(View::render('admin-ticket', ['title' => 'Тікет #' . $ticket['public_code'], 'description' => 'Обробка звернення користувача.', 'canonicalPath' => '/admin/tickets/' . $ticket['public_code'], 'pageSlug' => 'admin-ticket', 'indexable' => false, 'adminSection' => 'tickets', 'ticket' => $ticket, 'messages' => $messages, 'canManageTickets' => Auth::can('support.manage'), 'statusLabels' => ['open' => 'Відкритий', 'waiting_staff' => 'Очікує команди', 'waiting_user' => 'Очікує користувача', 'in_progress' => 'У роботі', 'resolved' => 'Вирішений', 'closed' => 'Закритий']]));
});

$router->post('/admin/tickets/{code}/status', static function (Request $request, array $params) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    $code = (string) ($params['code'] ?? ''); if (!Auth::can('support.manage')) { return $adminForbidden('Керування тікетами недоступне', 'Твоя роль не має дозволу на підтримку.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-ticket-status', 30, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/tickets/' . $code)); }
    $allowed = ['open', 'waiting_staff', 'waiting_user', 'in_progress', 'resolved', 'closed']; $status = $request->string('status'); if (!in_array($status, $allowed, true)) { flash('error', 'Недійсний статус.'); return Response::redirect(path_url('/admin/tickets/' . $code)); }
    try { Database::execute('UPDATE support_tickets SET status = :status, closed_at = CASE WHEN :close_status IN (\'closed\', \'resolved\') THEN NOW() ELSE NULL END, updated_at = NOW() WHERE public_code = :code', ['status' => $status, 'close_status' => $status, 'code' => $code]); TicketIntegration::updateStatus(['ticket' => ['site_code' => $code, 'status' => strtoupper($status)]]); $adminAudit($request, 'ticket.status_changed', ['ticket' => $code, 'status' => $status]); flash('success', 'Статус тікета оновлено.'); }
    catch (Throwable $exception) { Logger::error('admin.ticket_status', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося оновити статус.'); }
    return Response::redirect(path_url('/admin/tickets/' . $code));
});

$router->post('/admin/tickets/{code}/reply', static function (Request $request, array $params) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    $code = (string) ($params['code'] ?? ''); if (!Auth::can('support.manage')) { return $adminForbidden('Відповідь недоступна', 'Твоя роль не має дозволу на підтримку.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-ticket-reply', 20, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/tickets/' . $code)); }
    $body = mb_substr($request->string('message'), 0, 5000); if (mb_strlen($body) < 3) { flash('error', 'Відповідь занадто коротка.'); return Response::redirect(path_url('/admin/tickets/' . $code)); }
    try { $ticket = Database::one('SELECT id FROM support_tickets WHERE public_code = :code LIMIT 1', ['code' => $code]); if ($ticket === null) { return $adminForbidden('Тікет не знайдено', 'Перевір код звернення.', 404); } Database::execute('INSERT INTO ticket_messages (ticket_id, user_id, author_name, body, source, created_at) VALUES (:ticket_id, :user_id, :author_name, :body, :source, NOW())', ['ticket_id' => $ticket['id'], 'user_id' => Auth::user()['id'], 'author_name' => Auth::user()['username'] ?? 'Команда KRAI', 'body' => $body, 'source' => 'admin']); $messageId = Database::lastInsertId(); Database::execute("UPDATE support_tickets SET status = 'waiting_user', updated_at = NOW() WHERE id = :id", ['id' => $ticket['id']]); $user = Auth::user() ?? []; TicketIntegration::sendMessage(['ticket' => ['site_code' => $code, 'status' => 'WAITING_USER', 'source' => 'admin'], 'message' => ['id' => (string) $messageId, 'author_name' => (string) ($user['username'] ?? 'Команда KRAI'), 'author_discord_id' => (string) ($user['discord_id'] ?? ''), 'body' => $body]]); $adminAudit($request, 'ticket.replied', ['ticket' => $code]); flash('success', 'Відповідь додано.'); }
    catch (Throwable $exception) { Logger::error('admin.ticket_reply', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося додати відповідь.'); }
    return Response::redirect(path_url('/admin/tickets/' . $code));
});

$router->get('/admin/content', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування контенту.'); }
    try { $articles = Database::all('SELECT id, slug, category, title_uk, published_at, is_published, updated_at FROM news_articles ORDER BY updated_at DESC LIMIT 200'); }
    catch (Throwable $exception) { Logger::error('admin.content_list', ['message' => $exception->getMessage()]); return $adminForbidden('CMS тимчасово недоступна', 'Не вдалося завантажити матеріали.', 503); }
    $pageMeta = AdminStore::json('cms.page_meta', []);
    return Response::html(View::render('admin-content', ['title' => 'Контент', 'description' => 'Новини, правила та метадані сторінок.', 'canonicalPath' => '/admin/content', 'pageSlug' => 'admin-content', 'indexable' => false, 'adminSection' => 'content', 'articles' => $articles, 'pageMeta' => is_array($pageMeta) ? $pageMeta : []]));
});

$router->get('/admin/content/news/new', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування новин.'); }
    return Response::html(View::render('admin-news', ['title' => 'Нова новина', 'description' => 'Створення матеріалу.', 'canonicalPath' => '/admin/content/news/new', 'pageSlug' => 'admin-news-new', 'indexable' => false, 'adminSection' => 'content', 'article' => ['id' => 0, 'category' => 'Новини', 'is_published' => 0]]));
});

$router->get('/admin/content/news/{id}', static function (Request $request, array $params) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування новин.'); }
    $id = (int) ($params['id'] ?? 0);
    try { $article = Database::one('SELECT * FROM news_articles WHERE id = :id LIMIT 1', ['id' => $id]); }
    catch (Throwable $exception) { Logger::error('admin.news_view', ['message' => $exception->getMessage(), 'article_id' => $id]); return $adminForbidden('Новина тимчасово недоступна', 'Не вдалося завантажити матеріал.', 503); }
    if ($article === null) { return $adminForbidden('Новину не знайдено', 'Перевір адресу сторінки.', 404); }
    return Response::html(View::render('admin-news', ['title' => 'Редагування новини', 'description' => 'Зміна матеріалу KRAI NETWORK.', 'canonicalPath' => '/admin/content/news/' . $id, 'pageSlug' => 'admin-news', 'indexable' => false, 'adminSection' => 'content', 'article' => $article]));
});

$adminNewsSave = static function (Request $request, ?int $id) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування новин.'); }
    $redirect = $id ? path_url('/admin/content/news/' . $id) : path_url('/admin/content/news/new');
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-news-save', 20, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect($redirect); }
    $slug = strtolower($request->string('slug')); $category = mb_substr($request->string('category'), 0, 40); $titleUk = mb_substr($request->string('title_uk'), 0, 220); $titleEn = mb_substr($request->string('title_en'), 0, 220); $excerptUk = mb_substr($request->string('excerpt_uk'), 0, 500); $excerptEn = mb_substr($request->string('excerpt_en'), 0, 500); $bodyUk = mb_substr($request->string('body_uk'), 0, 30000); $bodyEn = mb_substr($request->string('body_en'), 0, 30000); $cover = mb_substr($request->string('cover_path'), 0, 255); $author = mb_substr($request->string('author_name', 'KRAI NETWORK'), 0, 80); $published = $request->input('is_published') ? 1 : 0; $publishedAt = $request->string('published_at');
    if (!preg_match('/^[a-z0-9][a-z0-9-]{1,159}$/', $slug) || $category === '' || $titleUk === '') { flash('error', 'Перевір slug, категорію та заголовок.'); return Response::redirect($redirect); }
    try {
        $params = ['slug' => $slug, 'category' => $category, 'title_uk' => $titleUk, 'title_en' => $titleEn ?: $titleUk, 'excerpt_uk' => $excerptUk, 'excerpt_en' => $excerptEn ?: $excerptUk, 'body_uk' => $bodyUk, 'body_en' => $bodyEn ?: $bodyUk, 'cover_path' => $cover ?: null, 'author_name' => $author ?: 'KRAI NETWORK', 'published_at' => $published && $publishedAt !== '' ? $publishedAt : null, 'is_published' => $published];
        if ($id) { Database::execute('UPDATE news_articles SET slug = :slug, category = :category, title_uk = :title_uk, title_en = :title_en, excerpt_uk = :excerpt_uk, excerpt_en = :excerpt_en, body_uk = :body_uk, body_en = :body_en, cover_path = :cover_path, author_name = :author_name, published_at = :published_at, is_published = :is_published, updated_at = NOW() WHERE id = :id', $params + ['id' => $id]); }
        else { Database::execute('INSERT INTO news_articles (slug, category, title_uk, title_en, excerpt_uk, excerpt_en, body_uk, body_en, cover_path, author_name, published_at, updated_at, is_published) VALUES (:slug, :category, :title_uk, :title_en, :excerpt_uk, :excerpt_en, :body_uk, :body_en, :cover_path, :author_name, :published_at, NOW(), :is_published)', $params); $id = Database::lastInsertId(); }
        $adminAudit($request, $id ? 'content.news_updated' : 'content.news_created', ['article_id' => $id, 'slug' => $slug]); flash('success', 'Новину збережено.');
    } catch (Throwable $exception) { Logger::error('admin.news_save', ['message' => $exception->getMessage(), 'article_id' => $id]); flash('error', 'Не вдалося зберегти новину. Перевір, чи slug не зайнятий.'); }
    return Response::redirect($id ? path_url('/admin/content/news/' . $id) : path_url('/admin/content'));
};

$router->post('/admin/content/news', static function (Request $request) use ($adminNewsSave): Response { return $adminNewsSave($request, null); });

$router->post('/admin/content/news/{id}', static function (Request $request, array $params) use ($adminNewsSave): Response { return $adminNewsSave($request, (int) ($params['id'] ?? 0)); });

$router->get('/admin/content/pages', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування сторінок.'); }
    $pageMeta = AdminStore::json('cms.page_meta', []);
    return Response::html(View::render('admin-pages', ['title' => 'Сторінки', 'description' => 'SEO-заголовки та описи публічних сторінок.', 'canonicalPath' => '/admin/content/pages', 'pageSlug' => 'admin-pages', 'indexable' => false, 'adminSection' => 'content', 'pageMeta' => is_array($pageMeta) ? $pageMeta : []]));
});

$router->post('/admin/content/pages', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування сторінок.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-pages-save', 10, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/content/pages')); }
    $submitted = $request->input('pages', []); $allowedPages = ['home', 'servers', 'monitoring', 'store', 'news', 'rules', 'support']; $result = ['uk' => [], 'en' => []];
    foreach (['uk', 'en'] as $locale) { foreach ($allowedPages as $page) { $values = is_array($submitted[$locale][$page] ?? null) ? $submitted[$locale][$page] : []; $result[$locale][$page] = ['title' => mb_substr((string) ($values['title'] ?? ''), 0, 220), 'description' => mb_substr((string) ($values['description'] ?? ''), 0, 500)]; } }
    try { AdminStore::putJson('cms.page_meta', $result); $adminAudit($request, 'content.pages_updated', ['pages' => $allowedPages]); flash('success', 'Метадані сторінок збережено.'); }
    catch (Throwable $exception) { Logger::error('admin.pages_save', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти сторінки.'); }
    return Response::redirect(path_url('/admin/content/pages'));
});

$router->get('/admin/content/rules', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування правил.'); }
    $stored = AdminStore::json('cms.rules', null); $catalog = is_array($stored) ? $stored : (array) content('rules_content', []); $page = array_merge($catalog, (array) ($catalog['uk'] ?? []));
    return Response::html(View::render('admin-rules', ['title' => 'Правила', 'description' => 'Редагування правил спільноти та сервера.', 'canonicalPath' => '/admin/content/rules', 'pageSlug' => 'admin-rules', 'indexable' => false, 'adminSection' => 'content', 'rulesPage' => $page]));
});

$router->post('/admin/content/rules', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('CMS недоступна', 'Твоя роль не має дозволу на редагування правил.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-rules-save', 10, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/content/rules')); }
    $stored = AdminStore::json('cms.rules', null); $catalog = is_array($stored) ? $stored : (array) content('rules_content', []); $page = array_merge($catalog, (array) ($catalog['uk'] ?? [])); $submitted = $request->input('rules', []);
    foreach ((array) ($page['items'] ?? []) as $index => &$item) { $values = is_array($submitted[$index] ?? null) ? $submitted[$index] : []; $item['title'] = mb_substr((string) ($values['title'] ?? $item['title'] ?? ''), 0, 220); $item['category'] = mb_substr((string) ($values['category'] ?? $item['category'] ?? ''), 0, 160); $item['items'] = array_values(array_map(static fn(mixed $value): string => mb_substr((string) $value, 0, 1000), (array) ($values['items'] ?? $item['items'] ?? []))); }
    unset($item); $page['title'] = mb_substr($request->string('page_title', (string) ($page['title'] ?? '')), 0, 220); $page['description'] = mb_substr($request->string('page_description', (string) ($page['description'] ?? '')), 0, 500);
    try {
        // Keep the EN locale intact: dropping it would blank the EN rules page.
        $enRules = is_array($catalog['en'] ?? null) ? $catalog['en'] : (array) (content('rules_content', [])['en'] ?? []);
        AdminStore::putJson('cms.rules', ['uk' => $page, 'en' => $enRules]);
        $adminAudit($request, 'content.rules_updated', ['items' => count((array) ($page['items'] ?? []))]); flash('success', 'Правила збережено.');
    }
    catch (Throwable $exception) { Logger::error('admin.rules_save', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти правила.'); }
    return Response::redirect(path_url('/admin/content/rules'));
});

$router->get('/admin/store', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Магазин недоступний', 'Твоя роль не має дозволу на керування магазином.'); }
    try { $products = Database::all('SELECT id, product_key, name, game, product_type, price, currency, is_active, updated_at FROM product_catalog ORDER BY id DESC LIMIT 200'); $orders = Database::all('SELECT o.public_code, o.product_name, o.amount, o.currency, o.status, o.created_at, u.username FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY o.updated_at DESC LIMIT 100'); }
    catch (Throwable $exception) { Logger::error('admin.store_list', ['message' => $exception->getMessage()]); return $adminForbidden('Магазин тимчасово недоступний', 'Не вдалося завантажити товари або замовлення.', 503); }
    return Response::html(View::render('admin-store', ['title' => 'Магазин', 'description' => 'Товари, замовлення та виконання покупок.', 'canonicalPath' => '/admin/store', 'pageSlug' => 'admin-store', 'indexable' => false, 'adminSection' => 'store', 'products' => $products, 'orders' => $orders, 'canManageStore' => Auth::can('store.manage')]));
});

$router->get('/admin/store/products/new', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Магазин недоступний', 'Твоя роль не має дозволу на редагування товарів.'); }
    return Response::html(View::render('admin-product', ['title' => 'Новий товар', 'description' => 'Створення товару магазину.', 'canonicalPath' => '/admin/store/products/new', 'pageSlug' => 'admin-product-new', 'indexable' => false, 'adminSection' => 'store', 'product' => ['id' => 0, 'currency' => 'UAH', 'is_active' => 1]]));
});

$router->get('/admin/store/products/{id}', static function (Request $request, array $params) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Магазин недоступний', 'Твоя роль не має дозволу на редагування товарів.'); }
    $id = (int) ($params['id'] ?? 0);
    try { $product = Database::one('SELECT * FROM product_catalog WHERE id = :id LIMIT 1', ['id' => $id]); }
    catch (Throwable $exception) { Logger::error('admin.product_view', ['message' => $exception->getMessage(), 'product_id' => $id]); return $adminForbidden('Товар тимчасово недоступний', 'Не вдалося завантажити товар.', 503); }
    if ($product === null) { return $adminForbidden('Товар не знайдено', 'Перевір адресу сторінки.', 404); }
    $metadata = json_decode((string) ($product['metadata_json'] ?? ''), true); $product = array_merge($product, is_array($metadata) ? $metadata : []);
    return Response::html(View::render('admin-product', ['title' => 'Редагування товару', 'description' => 'Зміна товару магазину.', 'canonicalPath' => '/admin/store/products/' . $id, 'pageSlug' => 'admin-product', 'indexable' => false, 'adminSection' => 'store', 'product' => $product]));
});

$adminProductSave = static function (Request $request, ?int $id) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Магазин недоступний', 'Твоя роль не має дозволу на редагування товарів.'); }
    $redirect = $id ? path_url('/admin/store/products/' . $id) : path_url('/admin/store/products/new');
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-product-save', 20, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect($redirect); }
    $key = strtolower($request->string('product_key')); $name = mb_substr($request->string('name'), 0, 120); $game = mb_substr($request->string('game'), 0, 40); $type = mb_substr($request->string('product_type'), 0, 40); $price = max(0, min(99999999, (float) $request->input('price', 0))); $currency = strtoupper(mb_substr($request->string('currency', 'UAH'), 0, 3)); $coinPrice = max(0, (int) $request->input('coin_price', 0)); $oldPrice = $request->string('old_price') !== '' ? max(0, (float) $request->input('old_price')) : null; $active = $request->input('is_active') ? 1 : 0;
    if (!preg_match('/^[a-z0-9][a-z0-9-]{1,79}$/', $key) || $name === '' || $game === '' || $type === '' || !preg_match('/^[A-Z]{3}$/', $currency)) { flash('error', 'Перевір ключ, назву, гру, тип і валюту.'); return Response::redirect($redirect); }
    $metadata = ['name_en' => mb_substr($request->string('name_en'), 0, 120), 'description_uk' => mb_substr($request->string('description_uk'), 0, 500), 'description_en' => mb_substr($request->string('description_en'), 0, 500), 'type_en' => mb_substr($request->string('type_en'), 0, 40), 'image' => mb_substr($request->string('image'), 0, 255), 'scope_uk' => mb_substr($request->string('scope_uk'), 0, 160), 'scope_en' => mb_substr($request->string('scope_en'), 0, 160), 'duration_uk' => mb_substr($request->string('duration_uk'), 0, 160), 'duration_en' => mb_substr($request->string('duration_en'), 0, 160), 'features_uk' => array_values(array_filter(array_map(static fn(mixed $value): string => mb_substr(trim((string) $value), 0, 160), (array) $request->input('features_uk', [])))), 'features_en' => array_values(array_filter(array_map(static fn(mixed $value): string => mb_substr(trim((string) $value), 0, 160), (array) $request->input('features_en', []))))];
    try { $params = ['product_key' => $key, 'name' => $name, 'game' => $game, 'product_type' => $type, 'price' => $price, 'currency' => $currency, 'coin_price' => $coinPrice ?: null, 'old_price' => $oldPrice, 'is_active' => $active, 'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)]; if ($id) { Database::execute('UPDATE product_catalog SET product_key = :product_key, name = :name, game = :game, product_type = :product_type, price = :price, currency = :currency, coin_price = :coin_price, old_price = :old_price, is_active = :is_active, metadata_json = :metadata_json, updated_at = NOW() WHERE id = :id', $params + ['id' => $id]); } else { Database::execute('INSERT INTO product_catalog (product_key, name, game, product_type, price, currency, coin_price, old_price, is_active, metadata_json, created_at, updated_at) VALUES (:product_key, :name, :game, :product_type, :price, :currency, :coin_price, :old_price, :is_active, :metadata_json, NOW(), NOW())', $params); $id = Database::lastInsertId(); } $adminAudit($request, $id ? 'store.product_updated' : 'store.product_created', ['product_id' => $id, 'product_key' => $key]); flash('success', 'Товар збережено.'); }
    catch (Throwable $exception) { Logger::error('admin.product_save', ['message' => $exception->getMessage(), 'product_id' => $id]); flash('error', 'Не вдалося зберегти товар. Перевір, чи ключ не зайнятий.'); }
    return Response::redirect($id ? path_url('/admin/store/products/' . $id) : path_url('/admin/store'));
};

$router->post('/admin/store/products', static function (Request $request) use ($adminProductSave): Response { return $adminProductSave($request, null); });

$router->post('/admin/store/products/{id}', static function (Request $request, array $params) use ($adminProductSave): Response { return $adminProductSave($request, (int) ($params['id'] ?? 0)); });

$router->get('/admin/store/orders', static function (Request $request) use ($adminGate, $adminForbidden): Response { return Response::redirect(path_url('/admin/store')); });

$router->get('/admin/store/orders/{code}', static function (Request $request, array $params) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Замовлення недоступні', 'Твоя роль не має дозволу на магазин.'); }
    $code = (string) ($params['code'] ?? '');
    try { $order = Database::one('SELECT o.*, u.username, u.email FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE o.public_code = :code LIMIT 1', ['code' => $code]); }
    catch (Throwable $exception) { Logger::error('admin.order_view', ['message' => $exception->getMessage()]); return $adminForbidden('Замовлення тимчасово недоступне', 'Не вдалося завантажити замовлення.', 503); }
    if ($order === null) { return $adminForbidden('Замовлення не знайдено', 'Перевір код замовлення.', 404); }
    return Response::html(View::render('admin-order', ['title' => 'Замовлення #' . $code, 'description' => 'Обробка замовлення.', 'canonicalPath' => '/admin/store/orders/' . $code, 'pageSlug' => 'admin-order', 'indexable' => false, 'adminSection' => 'store', 'order' => $order, 'statusLabels' => ['pending' => 'Очікує оплати', 'pending_ticket' => 'Очікує обробки', 'paid' => 'Оплачено', 'fulfilled' => 'Виконано', 'cancelled' => 'Скасовано', 'refunded' => 'Повернено']]));
});

$router->post('/admin/store/orders/{code}', static function (Request $request, array $params) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    $code = (string) ($params['code'] ?? ''); if (!Auth::can('store.manage')) { return $adminForbidden('Замовлення недоступні', 'Твоя роль не має дозволу на магазин.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-order-save', 30, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/store/orders/' . $code)); }
    $allowed = ['pending', 'pending_ticket', 'paid', 'fulfilled', 'cancelled', 'refunded']; $status = $request->string('status'); $note = mb_substr($request->string('staff_note'), 0, 5000); if (!in_array($status, $allowed, true)) { flash('error', 'Недійсний статус.'); return Response::redirect(path_url('/admin/store/orders/' . $code)); }
    try { Database::execute('UPDATE orders SET status = :status, staff_note = :staff_note, updated_at = NOW() WHERE public_code = :code', ['status' => $status, 'staff_note' => $note, 'code' => $code]); $adminAudit($request, 'store.order_updated', ['order' => $code, 'status' => $status]); flash('success', 'Замовлення оновлено.'); }
    catch (Throwable $exception) { Logger::error('admin.order_save', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося оновити замовлення.'); }
    return Response::redirect(path_url('/admin/store/orders/' . $code));
});

$router->get('/admin/security', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Безпека недоступна', 'Твоя роль не має дозволу на керування безпекою.'); }
    $userId = (int) Auth::user()['id']; $twoFactor = (array) AdminStore::json('admin.2fa.' . $userId, []); $sessions = [];
    try { $sessions = Database::all('SELECT id, created_at, expires_at FROM remember_tokens WHERE user_id = :user_id AND expires_at > NOW() ORDER BY created_at DESC', ['user_id' => $userId]); }
    catch (Throwable $exception) { Logger::error('admin.security_sessions', ['message' => $exception->getMessage()]); }
    $secret = (string) ($twoFactor['secret'] ?? ''); $issuer = rawurlencode('KRAI NETWORK'); $account = rawurlencode((string) (Auth::user()['username'] ?? 'admin')); $otpauth = $secret !== '' ? 'otpauth://totp/' . $issuer . ':' . $account . '?secret=' . rawurlencode($secret) . '&issuer=' . $issuer : '';
    return Response::html(View::render('admin-security', ['title' => 'Безпека', 'description' => '2FA та активні сесії адмін-панелі.', 'canonicalPath' => '/admin/security', 'pageSlug' => 'admin-security', 'indexable' => false, 'adminSection' => 'security', 'twoFactor' => $twoFactor, 'secret' => $secret, 'otpauth' => $otpauth, 'sessions' => $sessions, 'verifyRequired' => $request->string('verify') === '1']));
});

$router->post('/admin/security/2fa/start', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Безпека недоступна', 'Твоя роль не має дозволу на керування безпекою.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-2fa-start', 5, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/security')); }
    try { $userId = (int) Auth::user()['id']; AdminStore::putJson('admin.2fa.' . $userId, ['secret' => AdminStore::totpSecret(), 'enabled' => false, 'created_at' => date('Y-m-d H:i:s')]); $adminAudit($request, 'security.2fa_setup_started'); flash('success', 'Секрет 2FA створено. Додай його в застосунок та підтвердь кодом.'); }
    catch (Throwable $exception) { Logger::error('admin.2fa_start', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося створити 2FA.'); }
    return Response::redirect(path_url('/admin/security'));
});

$router->post('/admin/security/2fa/verify', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Безпека недоступна', 'Твоя роль не має дозволу на керування безпекою.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-2fa-verify', 8, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/security')); }
    $userId = (int) Auth::user()['id']; $twoFactor = (array) AdminStore::json('admin.2fa.' . $userId, []); $code = $request->string('code');
    if (!AdminStore::verifyTotp((string) ($twoFactor['secret'] ?? ''), $code)) { flash('error', 'Невірний код 2FA.'); return Response::redirect(path_url('/admin/security?verify=1')); }
    try { $twoFactor['enabled'] = true; AdminStore::putJson('admin.2fa.' . $userId, $twoFactor); $_SESSION['admin_2fa_verified_user_id'] = $userId; $adminAudit($request, 'security.2fa_enabled'); flash('success', '2FA увімкнено.'); }
    catch (Throwable $exception) { Logger::error('admin.2fa_verify', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося активувати 2FA.'); }
    return Response::redirect(path_url('/admin/security'));
});

$router->post('/admin/security/2fa/disable', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Безпека недоступна', 'Твоя роль не має дозволу на керування безпекою.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-2fa-disable', 5, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/security')); }
    $userId = (int) Auth::user()['id']; $twoFactor = (array) AdminStore::json('admin.2fa.' . $userId, []);
    if (!AdminStore::verifyTotp((string) ($twoFactor['secret'] ?? ''), $request->string('code'))) { flash('error', 'Для вимкнення потрібен актуальний код 2FA.'); return Response::redirect(path_url('/admin/security')); }
    try { AdminStore::putJson('admin.2fa.' . $userId, ['secret' => '', 'enabled' => false]); unset($_SESSION['admin_2fa_verified_user_id']); $adminAudit($request, 'security.2fa_disabled'); flash('success', '2FA вимкнено.'); }
    catch (Throwable $exception) { Logger::error('admin.2fa_disable', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося вимкнути 2FA.'); }
    return Response::redirect(path_url('/admin/security'));
});

$router->post('/admin/security/sessions/revoke', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Безпека недоступна', 'Твоя роль не має дозволу на керування сесіями.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-session-revoke', 5, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/security')); }
    try { Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id', ['user_id' => Auth::user()['id']]); $adminAudit($request, 'security.sessions_revoked'); flash('success', 'Запам’ятовані сесії відкликано.'); }
    catch (Throwable $exception) { Logger::error('admin.sessions_revoke', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося відкликати сесії.'); }
    return Response::redirect(path_url('/admin/security'));
});

$router->get('/admin/media', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('media.manage')) { return $adminForbidden('Медіаменеджер недоступний', 'Твоя роль не має дозволу на медіафайли.'); }
    $directory = PUBLIC_PATH . '/assets/uploads/admin'; if (!is_dir($directory)) { @mkdir($directory, 0750, true); } $alts = AdminStore::json('cms.media_alt', []); $alts = is_array($alts) ? $alts : []; $corpus = ''; foreach (['config', 'resources/views'] as $scanDir) { foreach (glob(BASE_PATH . '/' . $scanDir . '/*.php') ?: [] as $scanFile) { $corpus .= (string) @file_get_contents($scanFile); } } $corpus .= (string) @file_get_contents(PUBLIC_PATH . '/assets/css/app.min.css'); $files = [];
    foreach (glob($directory . '/*') ?: [] as $file) { if (!is_file($file) || str_ends_with($file, '.webp') && is_file(substr($file, 0, -5))) { continue; } $base = basename($file); $files[] = ['name' => $base, 'size' => filesize($file) ?: 0, 'modified' => filemtime($file) ?: 0, 'webp' => is_file($file . '.webp'), 'uses' => $base === '' ? 0 : substr_count($corpus, $base), 'alt' => (string) ($alts[$base] ?? '')]; }
    usort($files, static fn(array $left, array $right): int => $right['modified'] <=> $left['modified']);
    return Response::html(View::render('admin-media', ['title' => 'Медіаменеджер', 'description' => 'Завантаження та керування зображеннями.', 'canonicalPath' => '/admin/media', 'pageSlug' => 'admin-media', 'indexable' => false, 'adminSection' => 'media', 'files' => $files]));
});

$router->post('/admin/media/upload', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('media.manage')) { return $adminForbidden('Медіаменеджер недоступний', 'Твоя роль не має дозволу на медіафайли.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-media-upload', 20, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/media')); }
    $file = $_FILES['image'] ?? null; $error = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE; $size = is_array($file) ? (int) ($file['size'] ?? 0) : 0;
    if ($error !== UPLOAD_ERR_OK || $size < 1 || $size > 10 * 1024 * 1024 || !is_array($file) || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) { flash('error', 'Файл не прийнято. Максимум — 10 МБ.'); return Response::redirect(path_url('/admin/media')); }
    $finfo = new finfo(FILEINFO_MIME_TYPE); $mime = (string) $finfo->file($file['tmp_name']); $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($extensions[$mime]) || @getimagesize($file['tmp_name']) === false) { flash('error', 'Дозволені лише коректні JPG, PNG, WEBP або GIF.'); return Response::redirect(path_url('/admin/media')); }
    try { $directory = PUBLIC_PATH . '/assets/uploads/admin'; if (!is_dir($directory)) { @mkdir($directory, 0750, true); } $name = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime]; if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) { throw new RuntimeException('upload_move_failed'); } $webpCreated = false; if (in_array($mime, ['image/jpeg', 'image/png'], true) && function_exists('imagewebp')) { $src = $mime === 'image/jpeg' ? @imagecreatefromjpeg($directory . '/' . $name) : @imagecreatefrompng($directory . '/' . $name); if ($src !== false) { imagewebp($src, $directory . '/' . $name . '.webp', 82); imagedestroy($src); $webpCreated = true; } } $adminAudit($request, 'media.uploaded', ['name' => $name, 'mime' => $mime, 'webp' => $webpCreated]); flash('success', $webpCreated ? 'Зображення завантажено + WebP-копія.' : 'Зображення завантажено.'); }
    catch (Throwable $exception) { Logger::error('admin.media_upload', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти зображення.'); }
    return Response::redirect(path_url('/admin/media'));
});

$router->post('/admin/media/delete', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('media.manage')) { return $adminForbidden('Медіаменеджер недоступний', 'Твоя роль не має дозволу на медіафайли.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-media-delete', 20, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/media')); }
    $name = basename($request->string('name')); if (!preg_match('/^[0-9]{8,14}-[a-f0-9]{12}\.(?:jpg|png|webp|gif)$/', $name)) { flash('error', 'Недійсний файл.'); return Response::redirect(path_url('/admin/media')); }
    $path = PUBLIC_PATH . '/assets/uploads/admin/' . $name; if (is_file($path) && @unlink($path)) { $adminAudit($request, 'media.deleted', ['name' => $name]); flash('success', 'Зображення видалено.'); } else { flash('error', 'Файл не знайдено.'); }
    return Response::redirect(path_url('/admin/media'));
});

$router->get('/admin/audit', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    if (!Auth::can('audit.view')) {
        return $adminForbidden('Журнал недоступний', 'Твоя роль не має дозволу на аудит.');
    }
    try {
        $events = Database::all('SELECT a.id, a.event, a.context_json, a.ip_address, a.created_at, u.username FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 100');
        foreach ($events as &$event) {
            $context = json_decode((string) ($event['context_json'] ?? ''), true);
            $event['context_label'] = is_array($context) ? implode(' · ', array_map(static fn (mixed $key, mixed $value): string => (string) $key . ': ' . (is_scalar($value) ? (string) $value : '[data]'), array_keys($context), array_values($context))) : '—';
        }
        unset($event);
    } catch (Throwable $exception) {
        Logger::error('admin.audit_list', ['message' => $exception->getMessage()]);
        return $adminForbidden('Журнал тимчасово недоступний', 'Не вдалося завантажити події аудиту.', 503);
    }
    return Response::html(View::render('admin-audit', [
        'title' => 'Журнал дій',
        'description' => 'Контроль адміністративних змін і спроб доступу.',
        'canonicalPath' => '/admin/audit',
        'pageSlug' => 'admin-audit',
        'indexable' => false,
        'adminSection' => 'audit',
        'events' => $events,
    ]));
});

$router->get('/admin/settings', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Настройки недоступні', 'Твоя роль не має дозволу на налаштування сайту.'); }
    $stored = AdminStore::json('cms.settings', []);
    return Response::html(View::render('admin-settings', ['title' => 'Настройки сайту', 'description' => 'Спільні налаштування мережі.', 'canonicalPath' => '/admin/settings', 'pageSlug' => 'admin-settings', 'indexable' => false, 'adminSection' => 'settings', 'settings' => is_array($stored) ? $stored : []]));
});

$router->post('/admin/settings', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('security.manage')) { return $adminForbidden('Настройки недоступні', 'Твоя роль не має дозволу на налаштування сайту.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-settings-save', 20, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/settings')); }
    $submitted = is_array($request->input('settings', [])) ? $request->input('settings', []) : [];
    $banner = is_array($submitted['maintenance_banner'] ?? null) ? $submitted['maintenance_banner'] : [];
    $result = [
        'discord_invite' => mb_substr(trim((string) ($submitted['discord_invite'] ?? '')), 0, 300),
        'support_email' => filter_var(trim((string) ($submitted['support_email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '',
        'ga4_id' => preg_match('/^(G|UA|AW)-[A-Za-z0-9_-]{4,24}$/', trim((string) ($submitted['ga4_id'] ?? ''))) ? trim((string) $submitted['ga4_id']) : '',
        'maintenance_mode' => (bool) ($submitted['maintenance_mode'] ?? false),
        'maintenance_banner' => [
            'enabled' => (bool) ($banner['enabled'] ?? false),
            'text_uk' => mb_substr(trim((string) ($banner['text_uk'] ?? '')), 0, 220),
            'text_en' => mb_substr(trim((string) ($banner['text_en'] ?? '')), 0, 220),
            'link' => mb_substr(trim((string) ($banner['link'] ?? '')), 0, 300),
        ],
    ];
    try { AdminStore::putJson('cms.settings', $result); $adminAudit($request, 'settings.updated', []); flash('success', 'Налаштування збережено.'); }
    catch (Throwable $exception) { Logger::error('admin.settings_save', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти налаштування.'); }
    return Response::redirect(path_url('/admin/settings'));
});

$router->get('/admin/seo', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('SEO недоступне', 'Твоя роль не має дозволу на керування редиректами.'); }
    $stored = AdminStore::json('cms.redirects', []);
    return Response::html(View::render('admin-seo', ['title' => 'SEO: редиректи', 'description' => '301/302-перенаправлення.', 'canonicalPath' => '/admin/seo', 'pageSlug' => 'admin-seo', 'indexable' => false, 'adminSection' => 'seo', 'redirects' => is_array($stored) ? array_values($stored) : []]));
});

$router->post('/admin/seo/redirects', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('SEO недоступне', 'Твоя роль не має дозволу на керування редиректами.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-redirects-save', 30, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/seo')); }
    $stored = AdminStore::json('cms.redirects', []); $list = is_array($stored) ? array_values($stored) : [];
    $redirectInput = is_array($request->input('redirect')) ? $request->input('redirect') : [];
    $rawFrom = trim((string) ($redirectInput['from'] ?? ''));
    $from = '/' . trim(parse_url($rawFrom, PHP_URL_PATH) ?: $rawFrom, '/');
    $to = trim((string) ($redirectInput['to'] ?? ''));
    $code = in_array((int) ($request->input('redirect')['code'] ?? 301), [301, 302], true) ? (int) ($request->input('redirect')['code'] ?? 301) : 301;
    if ($from === '/' || $to === '') { flash('error', 'Перевір поля адрес.'); return Response::redirect(path_url('/admin/seo')); }
    if (!str_starts_with($to, '/') && !str_starts_with($to, 'https://') && !str_starts_with($to, 'http://')) { $to = '/' . ltrim($to, '/'); }
    $list = array_values(array_filter($list, static fn (array $item): bool => ($item['from'] ?? '') !== $from));
    $list[] = ['from' => $from, 'to' => $to, 'code' => $code];
    try { AdminStore::putJson('cms.redirects', $list); $adminAudit($request, 'seo.redirect_added', ['from' => $from, 'to' => $to, 'code' => $code]); flash('success', 'Редирект додано.'); }
    catch (Throwable $exception) { Logger::error('admin.redirect_add', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти редирект.'); }
    return Response::redirect(path_url('/admin/seo'));
});

$router->post('/admin/seo/redirects/delete', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('content.manage')) { return $adminForbidden('SEO недоступне', 'Твоя роль не має дозволу на керування редиректами.'); }
    if (!Security::verifyCsrf($request->string('_token'))) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/seo')); }
    $stored = AdminStore::json('cms.redirects', []); $list = is_array($stored) ? array_values($stored) : [];
    $index = (int) $request->string('index');
    if (isset($list[$index])) { $removed = $list[$index]; unset($list[$index]); $list = array_values($list); try { AdminStore::putJson('cms.redirects', $list); $adminAudit($request, 'seo.redirect_removed', ['from' => (string) ($removed['from'] ?? '')]); flash('success', 'Редирект видалено.'); } catch (Throwable $exception) { Logger::error('admin.redirect_delete', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося видалити редирект.'); } }
    return Response::redirect(path_url('/admin/seo'));
});

$router->post('/admin/users/{id}/status', static function (Request $request, array $params) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request);
    if ($denied !== null) {
        return $denied;
    }
    $id = (int) ($params['id'] ?? 0);
    if (!Auth::can('users.manage')) {
        return $adminForbidden('Модерація недоступна', 'Твоя роль не має дозволу на блокування акаунтів.');
    }
    if ($id === (int) (Auth::user()['id'] ?? 0)) {
        return $adminForbidden('Дію відхилено', 'Не можна змінювати статус власного акаунта.');
    }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-user-status', 20, 300)) {
        flash('error', 'Запит відхилено.');
        return Response::redirect(path_url('/admin/users/' . $id));
    }
    $action = $request->string('status_action');
    if ($action === 'ban') {
        if (Auth::adminRole() !== 'owner' && in_array((string) (Database::one('SELECT role FROM users WHERE id = :id LIMIT 1', ['id' => $id])['role'] ?? 'player'), ['owner'], true)) {
            return $adminForbidden('Дію відхилено', 'Блокувати Owner може лише Owner.');
        }
        $reason = mb_substr(trim($request->string('reason')), 0, 255);
        try {
            Database::execute(
                'UPDATE users SET status = :status, status_reason = :reason, status_updated_at = NOW(), updated_at = NOW() WHERE id = :id',
                ['status' => 'banned', 'reason' => $reason !== '' ? $reason : null, 'id' => $id],
            );
            Database::execute('DELETE FROM remember_tokens WHERE user_id = :user_id', ['user_id' => $id]);
            $adminAudit($request, 'users.banned', ['user_id' => $id, 'reason' => $reason]);
            flash('success', 'Акаунт заблоковано.');
        } catch (Throwable $exception) {
            Logger::error('admin.user_ban', ['message' => $exception->getMessage()]);
            flash('error', 'Не вдалося заблокувати акаунт.');
        }
    } elseif ($action === 'unban') {
        try {
            Database::execute(
                'UPDATE users SET status = :status, status_reason = NULL, status_updated_at = NOW(), updated_at = NOW() WHERE id = :id',
                ['status' => 'active', 'id' => $id],
            );
            $adminAudit($request, 'users.unbanned', ['user_id' => $id]);
            flash('success', 'Акаунт розблоковано.');
        } catch (Throwable $exception) {
            Logger::error('admin.user_unban', ['message' => $exception->getMessage()]);
            flash('error', 'Не вдалося розблокувати акаунт.');
        }
    } else {
        flash('error', 'Невідома дія.');
    }
    return Response::redirect(path_url('/admin/users/' . $id));
});

$router->get('/admin/store/promos', static function (Request $request) use ($adminGate, $adminForbidden): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Промокоди недоступні', 'Твоя роль не має дозволу на керування магазином.'); }
    try { $promos = Database::all('SELECT id, code, discount_type, discount_value, max_uses, used_count, expires_at, is_active FROM promo_codes ORDER BY id DESC LIMIT 200'); }
    catch (Throwable $exception) { Logger::error('admin.promos_list', ['message' => $exception->getMessage()]); $promos = []; }
    return Response::html(View::render('admin-promos', ['title' => 'Промокоди', 'description' => 'Керування промокодами магазину.', 'canonicalPath' => '/admin/store/promos', 'pageSlug' => 'admin-promos', 'indexable' => false, 'adminSection' => 'store', 'promos' => $promos]));
});

$router->post('/admin/store/promos', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Промокоди недоступні', 'Твоя роль не має дозволу на керування магазином.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-promo-save', 30, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/store/promos')); }
    $input = is_array($request->input('promo')) ? $request->input('promo') : [];
    $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($input['code'] ?? ''))) ?? '');
    $type = (string) ($input['discount_type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
    $value = (float) ($input['discount_value'] ?? 0);
    $maxUses = $input['max_uses'] ?? '' !== '' ? (int) ($input['max_uses'] ?? 0) : 0;
    $expires = trim((string) ($input['expires_at'] ?? ''));
    if ($code === '' || strlen($code) < 3 || $value <= 0 || ($type === 'percent' && $value > 100)) { flash('error', 'Перевір код і значення знижки.'); return Response::redirect(path_url('/admin/store/promos')); }
    try {
        Database::execute(
            'INSERT INTO promo_codes (code, discount_type, discount_value, max_uses, expires_at, is_active, created_at, updated_at) VALUES (:code, :type, :value, :max_uses, :expires, 1, NOW(), NOW()) ON DUPLICATE KEY UPDATE discount_type = VALUES(discount_type), discount_value = VALUES(discount_value), max_uses = VALUES(max_uses), expires_at = VALUES(expires_at), is_active = 1, updated_at = NOW()',
            ['code' => $code, 'type' => $type, 'value' => $value, 'max_uses' => $maxUses > 0 ? $maxUses : null, 'expires' => $expires !== '' ? date('Y-m-d H:i:s', strtotime($expires)) : null],
        );
        $adminAudit($request, 'store.promo_saved', ['code' => $code, 'type' => $type, 'value' => $value]);
        flash('success', 'Промокод збережено.');
    } catch (Throwable $exception) { Logger::error('admin.promo_save', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти промокод.'); }
    return Response::redirect(path_url('/admin/store/promos'));
});

$router->post('/admin/store/promos/delete', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('store.manage')) { return $adminForbidden('Промокоди недоступні', 'Твоя роль не має дозволу на керування магазином.'); }
    if (!Security::verifyCsrf($request->string('_token'))) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/store/promos')); }
    $id = (int) $request->string('id');
    try { Database::execute('DELETE FROM promo_codes WHERE id = :id', ['id' => $id]); $adminAudit($request, 'store.promo_deleted', ['id' => $id]); flash('success', 'Промокод видалено.'); }
    catch (Throwable $exception) { Logger::error('admin.promo_delete', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося видалити промокод.'); }
    return Response::redirect(path_url('/admin/store/promos'));
});


$router->post('/admin/media/alt', static function (Request $request) use ($adminGate, $adminForbidden, $adminAudit): Response {
    $denied = $adminGate($request); if ($denied !== null) { return $denied; }
    if (!Auth::can('media.manage')) { return $adminForbidden('Медіаменеджер недоступний', 'Твоя роль не має дозволу на медіафайли.'); }
    if (!Security::verifyCsrf($request->string('_token')) || !Security::rateLimit('admin-media-alt', 40, 300)) { flash('error', 'Запит відхилено.'); return Response::redirect(path_url('/admin/media')); }
    $name = basename(trim($request->string('name')));
    $path = PUBLIC_PATH . '/assets/uploads/admin/' . $name;
    if ($name === '' || !is_file($path)) { flash('error', 'Файл не знайдено.'); return Response::redirect(path_url('/admin/media')); }
    $alt = mb_substr(trim($request->string('alt')), 0, 300);
    try { $alts = AdminStore::json('cms.media_alt', []); $alts = is_array($alts) ? $alts : []; if ($alt === '') { unset($alts[$name]); } else { $alts[$name] = $alt; } AdminStore::putJson('cms.media_alt', $alts); $adminAudit($request, 'media.alt_updated', ['name' => $name]); flash('success', 'Alt-текст збережено.'); }
    catch (Throwable $exception) { Logger::error('admin.media_alt', ['message' => $exception->getMessage()]); flash('error', 'Не вдалося зберегти alt-текст.'); }
    return Response::redirect(path_url('/admin/media'));
});
