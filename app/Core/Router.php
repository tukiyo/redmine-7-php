<?php
declare(strict_types=1);

namespace Redmine\Core;

final class Router
{
    /** @var array<int, array{methods: string[], pattern: string, regex: string, handler: array{0: string, 1: string}, defaults: array}> */
    private array $routes = [];

    public function add(array|string $methods, string $pattern, array $handler, array $defaults = []): void
    {
        $methods = is_array($methods) ? array_map('strtoupper', $methods) : [strtoupper($methods)];
        $regex = $this->compilePattern($pattern);
        $this->routes[] = [
            'methods' => $methods,
            'pattern' => $pattern,
            'regex' => $regex,
            'handler' => $handler,
            'defaults' => $defaults,
        ];
    }

    public function get(string $pattern, array $handler, array $defaults = []): void
    {
        $this->add(['GET', 'HEAD'], $pattern, $handler, $defaults);
    }

    public function post(string $pattern, array $handler, array $defaults = []): void
    {
        $this->add(['POST'], $pattern, $handler, $defaults);
    }

    public function put(string $pattern, array $handler, array $defaults = []): void
    {
        $this->add(['PUT', 'PATCH'], $pattern, $handler, $defaults);
    }

    public function delete(string $pattern, array $handler, array $defaults = []): void
    {
        $this->add(['DELETE'], $pattern, $handler, $defaults);
    }

    public function match(array $methods, string $pattern, array $handler, array $defaults = []): void
    {
        $this->add($methods, $pattern, $handler, $defaults);
    }

    private function compilePattern(string $pattern): string
    {
        $normalized = '/' . trim($pattern, '/');
        // Replace :param or :param(regex)
        $regex = preg_replace_callback('/:([a-zA-Z_][a-zA-Z0-9_]*)(?:\(([^)]+)\))?/', function (array $m): string {
            $name = $m[1];
            $constraint = $m[2] ?? '[^/]+';
            return "(?P<{$name}>{$constraint})";
        }, $normalized);
        return '#^' . $regex . '$#u';
    }

    public function dispatch(Request $request): Response
    {
        foreach ($this->routes as $route) {
            if (!in_array($request->method, $route['methods'], true)) {
                continue;
            }
            if (preg_match($route['regex'], $request->path, $matches)) {
                $params = $route['defaults'];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = $value;
                    }
                }
                $request->params = $params;
                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass($request);
                return $controller->runAction($action);
            }
        }

        if ($request->isJson()) {
            return Response::json(['error' => 'Not Found', 'path' => $request->path], 404);
        }

        $html = View::render('layouts/error', [
            'status' => 404,
            'title' => '404',
            'pageTitle' => '404',
            'message' => I18n::t('notice_file_not_found'),
            'project' => null,
            'currentUser' => Auth::user(),
            'currentMenuItem' => '',
            'request' => $request,
            'flashes' => [],
            'allProjects' => \Redmine\Models\Project::visibleForUser(Auth::user()),
        ]);
        return Response::html($html, 404);
    }
}
