<?php

declare(strict_types=1);

namespace Broken\Core;

use Closure;

final class Router
{
    /** @var list<array{method: string, pattern: string, handler: Closure}> */
    private array $routes = [];

    public function get(string $pattern, Closure $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, Closure $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function patch(string $pattern, Closure $handler): void
    {
        $this->add('PATCH', $pattern, $handler);
    }

    public function put(string $pattern, Closure $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function delete(string $pattern, Closure $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    private function add(string $method, string $pattern, Closure $handler): void
    {
        $this->routes[] = compact('method', 'pattern', 'handler');
    }

    public function dispatch(Request $request): Response
    {
        $routeMethod = $request->method() === 'HEAD' ? 'GET' : $request->method();
        foreach ($this->routes as $route) {
            if ($route['method'] !== $routeMethod) {
                continue;
            }

            $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static fn (array $match): string => '(?P<' . $match[1] . '>[a-zA-Z0-9_-]+)', $route['pattern']);
            if (!preg_match('#^' . $regex . '$#', $request->path(), $matches)) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            return ($route['handler'])($request, $params);
        }

        return Response::html(View::render('errors/404', [
            'title' => t('errors.404_title'),
            'description' => t('errors.404_text'),
            'canonicalPath' => '/404',
            'pageSlug' => '404',
            'indexable' => false,
        ]), 404);
    }
}
