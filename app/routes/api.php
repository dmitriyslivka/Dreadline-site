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

$router->get('/api/monitoring', static fn (): Response => Response::json(MonitoringService::payload()));

$router->post('/api/monitoring/ingest', static function (Request $request): Response {
    $expected = (string) Config::get('monitoring.ingest_token', '');
    if ($expected === '') {
        return Response::json(['error' => 'monitoring_ingest_not_configured'], 503);
    }

    $authorization = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    $provided = str_starts_with($authorization, 'Bearer ')
        ? trim(substr($authorization, 7))
        : '';
    $provided = $provided !== '' ? $provided : trim((string) ($_SERVER['HTTP_X_KRAI_MONITOR_TOKEN'] ?? ''));
    if ($provided === '' || !hash_equals($expected, $provided)) {
        return Response::json(['error' => 'unauthorized'], 401);
    }

    $raw = $request->rawBody();
    if ($raw === '' || strlen($raw) > 262144) {
        return Response::json(['error' => 'invalid_payload'], 400);
    }
    $payload = json_decode($raw, true);
    if (!is_array($payload) || ($payload['schema'] ?? '') !== 'krai-monitor/v1') {
        return Response::json(['error' => 'unsupported_schema'], 400);
    }

    $serverKey = is_scalar($payload['server_key'] ?? null) ? trim((string) $payload['server_key']) : '';
    if ($serverKey === '') {
        return Response::json(['error' => 'unknown_server'], 404);
    }

    try {
        // Any configured game server can ingest; live state lands in
        // server_monitoring, history in server_status_snapshots.
        $result = \Broken\Services\GameServerService::ingest($serverKey, $payload);
    } catch (\Broken\Core\ValidationException) {
        return Response::json(['error' => 'unknown_server'], 404);
    } catch (Throwable $exception) {
        Logger::error('monitoring.ingest', ['message' => $exception->getMessage(), 'server_key' => $serverKey]);
        return Response::json(['error' => 'storage_unavailable'], 503);
    }

    return Response::json(['ok' => true, 'server_key' => $serverKey, 'status' => $result['status'] ?? null, 'received_at' => gmdate('c')]);
});

$router->post('/api/checkout', static function (Request $request): Response {
    if (!Auth::check()) {
        return Response::json(['ok' => false, 'error' => 'UNAUTHENTICATED', 'message' => 'Увійди, щоб оформити замовлення.'], 401);
    }
    $storeSettings = (array) AdminStore::json('cms.settings', []);
    if (!(bool) ($storeSettings['store_enabled'] ?? true)) {
        return Response::json(['ok' => false, 'error' => 'STORE_DISABLED', 'message' => 'Магазин тимчасово вимкнено.'], 503);
    }
    $token = $request->header('X-CSRF-Token');
    if ($token === '') {
        $token = (string) ($request->input('_token') ?? '');
    }
    if (!Security::verifyCsrf($token) || !Security::rateLimit('checkout', 10, 600)) {
        return Response::json(['ok' => false, 'error' => 'REJECTED', 'message' => 'Запит відхилено. Онови сторінку.'], 419);
    }
    $payload = $request->json() ?: ['items' => $request->input('items', []), 'promo_code' => $request->string('promo_code')];
    try {
        $order = \Broken\Services\OrderService::createFromCheckout(
            (int) Auth::user()['id'],
            is_array($payload['items'] ?? null) ? $payload['items'] : [],
            isset($payload['promo_code']) ? (string) $payload['promo_code'] : null,
            $request,
        );
    } catch (\Broken\Core\ValidationException $exception) {
        return Response::json(['ok' => false, 'error' => 'VALIDATION', 'message' => $exception->getMessage(), 'fields' => $exception->errors], 422);
    } catch (Throwable $exception) {
        Logger::error('checkout.create', ['message' => $exception->getMessage()]);
        return Response::json(['ok' => false, 'error' => 'SERVER_ERROR', 'message' => 'Не вдалося створити замовлення. Спробуй пізніше.'], 500);
    }
    return Response::json([
        'ok' => true,
        'order' => ['code' => $order['public_code'], 'status' => $order['status'], 'total' => (float) $order['total'], 'currency' => $order['currency']],
    ], 201);
});

$router->post('/api/payments/webhook', static function (Request $request): Response {
    if ($request->rawBody() === '' || strlen($request->rawBody()) > 262144) {
        return Response::json(['ok' => false, 'error' => 'INVALID_PAYLOAD'], 400);
    }
    $payload = json_decode($request->rawBody(), true);
    if (!is_array($payload)) {
        return Response::json(['ok' => false, 'error' => 'INVALID_JSON'], 400);
    }
    $result = \Broken\Services\PaymentService::handleWebhook($request, $payload);
    $status = ($result['ok'] ?? false) ? 200 : ($result['error'] === 'PAYMENTS_WEBHOOK_NOT_CONFIGURED' ? 503 : ($result['error'] === 'INVALID_SIGNATURE' ? 401 : 400));
    return Response::json($result, $status);
});

$router->post('/api/promo/validate', static function (Request $request): Response {
    if (!Security::rateLimit('promo-validate', 10, 60)) {
        return Response::json(['ok' => false, 'message' => 'Занадто багато запитів. Спробуй за хвилину.'], 429);
    }
    $payload = json_decode($request->rawBody(), true);
    if (!is_array($payload)) {
        return Response::json(['ok' => false, 'message' => 'Некоректний запит.'], 400);
    }
    $code = (string) ($payload['code'] ?? '');
    $subtotal = is_numeric($payload['subtotal'] ?? null) ? (float) $payload['subtotal'] : 0.0;
    return Response::json(\Broken\Core\PromoCode::validate($code, $subtotal));
});
