<?php

namespace Core;

class Router
{
    private array $routes = [];

    // ===============================
    // 📌 REGISTER ROUTES
    // ===============================

    public function get(string $uri, callable $action): void
    {
        $this->addRoute('GET', $uri, $action);
    }

    public function post(string $uri, callable $action): void
    {
        $this->addRoute('POST', $uri, $action);
    }

    private function addRoute(string $method, string $uri, callable $action): void
    {
        $this->routes[$method][] = [
            'pattern' => $this->convertToRegex($uri),
            'action' => $action,
            'uri' => $uri // utile debug
        ];
    }

    // ===============================
    // 🚀 DISPATCH
    // ===============================

    public function dispatch(Request $request): Response
    {
        $method = strtoupper($request->method());

        // HEAD fallback → GET
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $uri = $this->normalizeUri($request->uri());

        if (!isset($this->routes[$method])) {
            return $this->methodNotAllowed($method);
        }

        foreach ($this->routes[$method] as $route) {

            if (preg_match($route['pattern'], $uri, $matches)) {

                array_shift($matches); // remove full match

                try {
                    $response = call_user_func_array(
                        $route['action'],
                        array_merge([$request], $matches)
                    );

                    if (!$response instanceof Response) {
                        return new Response([
                            'status' => 'error',
                            'error' => 'Invalid response type'
                        ], 500);
                    }

                    return $response;

                } catch (\Throwable $e) {

                    return new Response([
                        'status' => 'error',
                        'error' => APP_ENV === 'dev'
                            ? $e->getMessage()
                            : 'Server error'
                    ], 500);
                }
            }
        }

        return $this->notFound($uri, $method);
    }

    // ===============================
    // 🔧 HELPERS
    // ===============================

    private function normalizeUri(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);

        if (!$path) {
            return '/';
        }

        return rtrim($path, '/') ?: '/';
    }

    private function convertToRegex(string $uri): string
    {
        // /api/wallet/{id} → /api/wallet/([^/]+)
        $pattern = preg_replace('#\{[\w]+\}#', '([^/]+)', $uri);

        return '#^' . rtrim($pattern, '/') . '$#';
    }

    // ===============================
    // ❌ RESPONSES
    // ===============================

    private function notFound(string $uri, string $method): Response
    {
        return new Response([
            'status' => 'error',
            'error' => 'Route not found',
            'debug' => APP_ENV === 'dev' ? [
                'uri' => $uri,
                'method' => $method
            ] : null
        ], 404);
    }

    private function methodNotAllowed(string $method): Response
    {
        return new Response([
            'status' => 'error',
            'error' => 'Method not allowed',
            'method' => $method
        ], 405);
    }

    // ===============================
    // 🧪 DEBUG (optionnel)
    // ===============================

    public function listRoutes(): array
    {
        return $this->routes;
    }
}