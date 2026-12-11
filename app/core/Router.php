<?php

namespace App\Core;

/**
 * Simple Front-Controller Router
 * Supports exact paths and named parameters like /tickets/{id}.
 */
class Router
{
    private array $routes = [];

    public function get(string $pattern, array $handler): void
    {
        $this->addRoute('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): void
    {
        $this->addRoute('POST', $pattern, $handler);
    }

    private function addRoute(string $method, string $pattern, array $handler): void
    {
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . rtrim($regex, '/') . '/?$#';
        if ($pattern === '/') {
            $regex = '#^/$#';
        }
        $this->routes[] = [
            'method' => $method,
            'regex' => $regex,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uriPath): void
    {
        $base = Helpers::basePath();
        if ($base !== '' && str_starts_with($uriPath, $base)) {
            $uriPath = substr($uriPath, strlen($base));
        }
        $uriPath = '/' . ltrim($uriPath, '/');
        if ($uriPath !== '/') {
            $uriPath = rtrim($uriPath, '/');
        }

        // Verify CSRF on all POST requests automatically
        if ($method === 'POST') {
            Csrf::requireValid();
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $uriPath, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                [$class, $action] = $route['handler'];
                $controller = new $class();
                $controller->$action($params);
                return;
            }
        }

        http_response_code(404);
        View::render('shared/404', [
            'title'       => 'Page Not Found',
            'requestPath' => $uriPath,
            'staffUser'   => Auth::user(),
        ], null);
    }
}
