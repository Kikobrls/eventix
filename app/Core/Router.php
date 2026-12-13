<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $uri, string $handler, array $roles = [], bool $csrf = false): void
    {
        $this->add('GET', $uri, $handler, $roles, $csrf);
    }

    public function post(string $uri, string $handler, array $roles = [], bool $csrf = true): void
    {
        $this->add('POST', $uri, $handler, $roles, $csrf);
    }

    private function add(string $method, string $uri, string $handler, array $roles, bool $csrf): void
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $uri);
        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
            'roles' => $roles,
            'csrf' => $csrf,
        ];
    }

    public function dispatch(string $method, string $requestUri): void
    {
        $path = $this->normalizePath($requestUri);

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) {
                continue;
            }
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }

            if ($route['csrf'] && $route['method'] === 'POST') {
                Csrf::validateRequest();
            }

            if (!$this->guardAccess($route['roles'], $path)) {
                return;
            }

            $this->invoke($route['handler'], $matches);
            return;
        }

        self::abort(404, 'Halaman tidak ditemukan.');
    }

    /**
     * Strip the application base path and normalize to "/seg/seg" form.
     */
    private function normalizePath(string $requestUri): string
    {
        $path = parse_url($requestUri, PHP_URL_PATH) ?? '/';
        $base = App::baseUrl();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        return '/' . trim($path, '/');
    }

    /**
     * Enforce authentication/authorization for a matched route.
     * Returns false when the request has already been handled (403 page);
     * redirects to /login (and exits) when the visitor is a guest.
     */
    private function guardAccess(array $roles, string $path): bool
    {
        if (!$roles) {
            return true;
        }
        if (!Auth::check()) {
            Session::put('_intended', $path);
            flash('error', 'Silakan login terlebih dahulu.');
            redirect('/login');
        }
        if (!Auth::hasAnyRole($roles)) {
            http_response_code(403);
            View::render('errors.403', ['title' => 'Akses Ditolak'], 'layouts.public');
            return false;
        }
        return true;
    }

    private function invoke(string $handler, array $matches): void
    {
        $params = [];
        foreach ($matches as $key => $value) {
            if (!is_int($key)) {
                $params[$key] = urldecode($value);
            }
        }

        [$class, $action] = explode('@', $handler);
        $controllerClass = 'App\\Controllers\\' . $class;
        if (!class_exists($controllerClass)) {
            self::abort(500, 'Controller tidak ditemukan: ' . $controllerClass);
        }
        $controller = new $controllerClass();
        $controller->{$action}($params);
    }

    public static function abort(int $code, string $message = ''): void
    {
        http_response_code($code);
        View::render('errors.generic', ['code' => $code, 'message' => $message], 'layouts.public');
        exit;
    }
}
