<?php

declare(strict_types=1);

namespace App\Http;

final class Router
{
    private array $routes = [];
    public function register(object $controller): void
    {
        foreach (
            (new \ReflectionObject($controller))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method
        ) {
            foreach ($method->getAttributes(Route::class) as $attribute) {
                $route = $attribute->newInstance();
                $pattern = preg_quote($route->path, '~');
                $pattern = str_replace(
                    ['\{id\}', '\{slug\}', '\{uuid\}'],
                    ['(?P<id>[1-9][0-9]{0,17})', '(?P<slug>[a-z0-9-]+)', '(?P<uuid>[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12})'],
                    $pattern,
                );
                $this->routes[] = [
                    $route,
                    '~^' . $pattern . '$~D',
                    $controller,
                    $method->getName(),
                ];
            }
        }
    }
    public function dispatch(Request $request): Response
    {
        $pathMatched = false;
        foreach ($this->routes as [$route, $pattern, $controller, $action]) {
            if (!preg_match($pattern, $request->path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route->method !== $request->method) {
                continue;
            }
            if ($route->access !== 'public' && !$request->user) {
                if (!$request->wantsJson()) {
                    return Response::redirect('/login');
                }
                throw new HttpException(401, 'A valid bearer token is required.');
            }
            if ($route->access === 'Admin' && ($request->user['role'] ?? null) !== 'Admin') {
                throw new HttpException(403, 'Only administrators can manage products.');
            }
            if (!$request->isApi() && $request->method !== 'GET') {
                $token = $request->text('_csrf');
                if ($token === '' || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
                    throw new HttpException(
                        419,
                        'Your form expired. Reload the page and try again.',
                    );
                }
            }

            $arguments = [$request];
            $parameters = (new \ReflectionMethod($controller, $action))->getParameters();
            foreach (array_slice($parameters, 1) as $parameter) {
                $name = $parameter->getName();
                if (!isset($matches[$name])) {
                    throw new \LogicException('Missing route parameter: ' . $name);
                }
                $arguments[] = $name === 'id' ? (int) $matches[$name] : $matches[$name];
            }

            return $controller->$action(...$arguments);
        }
        throw new HttpException(
            $pathMatched ? 405 : 404,
            $pathMatched
                ? 'This HTTP method is not supported here.'
                : 'We could not find that page.',
        );
    }
}
