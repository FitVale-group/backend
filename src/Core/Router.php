<?php

declare(strict_types=1);

namespace FitVale\Core;

/**
 * Roteador mínimo. Níveis de acesso por rota:
 *  - public:    sem login
 *  - any:       qualquer usuário logado (padrão)
 *  - aluno / instrutor / admin: só esse tipo de usuário
 *  - lista separada por vírgula (ex.: "instrutor,admin"): qualquer um dos tipos
 */
final class Router
{
    /** @var list<array{method:string,regex:string,handler:array{0:class-string,1:string},access:string}> */
    private array $routes = [];

    /** @param array{0:class-string,1:string} $handler */
    public function add(string $method, string $pattern, array $handler, string $access = 'any'): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'access' => $access];
    }

    public function get(string $pattern, array $handler, string $access = 'any'): void
    {
        $this->add('GET', $pattern, $handler, $access);
    }

    public function post(string $pattern, array $handler, string $access = 'any'): void
    {
        $this->add('POST', $pattern, $handler, $access);
    }

    public function put(string $pattern, array $handler, string $access = 'any'): void
    {
        $this->add('PUT', $pattern, $handler, $access);
    }

    public function delete(string $pattern, array $handler, string $access = 'any'): void
    {
        $this->add('DELETE', $pattern, $handler, $access);
    }

    public function dispatch(Request $request): void
    {
        if ($request->method() === 'OPTIONS') {
            Response::empty()->send();
            return;
        }

        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $request->method()) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            Auth::authorize($request, $route['access']);

            [$class, $method] = $route['handler'];
            $response = (new $class())->$method($request, $params);
            $response->send();
            return;
        }

        throw $pathMatched
            ? new HttpException(405, 'Método não permitido.')
            : HttpException::notFound('Rota não encontrada.');
    }
}
