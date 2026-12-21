<?php
declare(strict_types=1);

use Broken\Core\Request;
use Broken\Core\Response;
use Broken\Services\CareerService;

// Included by admin-api.php; uses its session/RBAC/CSRF/error guards.
$router->get('/admin/api/vacancies', $handle(static function (Request $request) use ($guard): Response {
    if ($denied = $guard($request, 'careers.manage', false)) { return $denied; }
    $result = CareerService::listing($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));
$router->post('/admin/api/vacancies', $handle(static function (Request $request) use ($guard, $actorId): Response {
    if ($denied = $guard($request, 'careers.manage', true)) { return $denied; }
    return Response::json(['data' => CareerService::create($request->json(), $request, $actorId())], 201);
}));
$router->get('/admin/api/vacancies/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    if ($denied = $guard($request, 'careers.manage', false)) { return $denied; }
    return Response::json(['data' => CareerService::find((int) $params['id'])]);
}));
$router->patch('/admin/api/vacancies/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    if ($denied = $guard($request, 'careers.manage', true)) { return $denied; }
    return Response::json(['data' => CareerService::update((int) $params['id'], $request->json(), $request, $actorId())]);
}));
$router->post('/admin/api/vacancies/{id}/archive', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    if ($denied = $guard($request, 'careers.manage', true)) { return $denied; }
    return Response::json(['data' => CareerService::archive((int) $params['id'], $request, $actorId())]);
}));
$router->get('/admin/api/candidates', $handle(static function (Request $request) use ($guard): Response {
    if ($denied = $guard($request, 'careers.manage', false)) { return $denied; }
    $result = CareerService::applications($request);
    return Response::json(['data' => $result['rows'], 'meta' => $result['meta']]);
}));
$router->get('/admin/api/candidates/{id}', $handle(static function (Request $request, array $params) use ($guard): Response {
    if ($denied = $guard($request, 'careers.manage', false)) { return $denied; }
    return Response::json(['data' => CareerService::findApplication((int) $params['id'])]);
}));
$router->patch('/admin/api/candidates/{id}', $handle(static function (Request $request, array $params) use ($guard, $actorId): Response {
    if ($denied = $guard($request, 'careers.manage', true)) { return $denied; }
    return Response::json(['data' => CareerService::updateApplication((int) $params['id'], $request->json(), $request, $actorId())]);
}));
