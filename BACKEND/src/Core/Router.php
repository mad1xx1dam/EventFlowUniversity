<?php
namespace App\Core;

class Router {
    private array $routes = [];

    public function add(string $method, string $path, array $handler, array $middlewares = []): void {
        $pathRegex = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([a-zA-Z0-9_-]+)', $path);
        $this->routes[] = [
            'method' => $method,
            'path' => '#^' . $pathRegex . '$#',
            'handler' => $handler,
            'middlewares' => $middlewares
        ];
    }

    public function dispatch(Request $request): void {
        $uri = $request->getUri();
        $method = $request->getMethod();

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['path'], $uri, $matches)) {
                array_shift($matches);
                
                foreach ($route['middlewares'] as $middlewareDef) {
                    // проверяем, передан ли массив с параметрами или просто имя класса
                    if (is_array($middlewareDef)) {
                        $middlewareClass = $middlewareDef[0];
                        $params = $middlewareDef[1];
                        $middleware = new $middlewareClass();
                        $middleware->handle($request, $params);
                    } else {
                        $middlewareClass = $middlewareDef;
                        $middleware = new $middlewareClass();
                        $middleware->handle($request);
                    }
                }
                
                $controllerName = $route['handler'][0];
                $action = $route['handler'][1];
                
                $controller = new $controllerName();
                call_user_func_array([$controller, $action], [$request, ...$matches]);
                return;
            }
        }

        throw new HttpException("Маршрут не найден", 404);
    }
}