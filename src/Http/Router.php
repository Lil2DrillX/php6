<?php
declare(strict_types=1);
namespace Course\Http;

final class Router
{
    /** @var array<int, array{method: string, path: string, regex: string, paramNames: array<int, string>, handler: callable}> */
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $normalizedMethod = strtoupper(trim($method));
        $normalizedPath = self::normalizePath($path);

        $paramNames = [];
        $regexPattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $matches) use (&$paramNames): string {
                $paramNames[] = $matches[1];
                return '([^/]+)';
            },
            preg_quote($normalizedPath, '#')
        );

        // preg_quote экранирует фигурные скобки, поэтому заменим экранированные \{name\}
        $regexPattern = preg_replace_callback(
            '/\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\}/',
            static function (array $matches) use (&$paramNames): string {
                $paramNames[] = $matches[1];
                return '([^/]+)';
            },
            '#^' . self::buildPattern($normalizedPath, $paramNames) . '$#'
        );

        $this->routes[] = [
            'method' => $normalizedMethod,
            'path' => $normalizedPath,
            'regex' => $regexPattern,
            'paramNames' => $paramNames,
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $method = strtoupper($request->method);
        $path = self::normalizePath($request->path);
        $effectiveMethods = $method === 'HEAD' ? ['HEAD', 'GET'] : [$method];

        $pathMatched = false;

        foreach ($effectiveMethods as $candidateMethod) {
            foreach ($this->routes as $route) {
                if (!preg_match($route['regex'], $path, $matches)) {
                    continue;
                }

                $pathMatched = true;

                if ($route['method'] !== $candidateMethod) {
                    continue;
                }

                $args = [];
                foreach ($route['paramNames'] as $index => $name) {
                    $rawValue = $matches[$index + 1] ?? null;
                    if ($name === 'id') {
                        if ($rawValue === null || !preg_match('/^\d+$/', $rawValue)) {
                            throw new HttpError(404, 'not_found', 'Запись не найдена');
                        }
                        $args[] = (int) $rawValue;
                    } else {
                        $args[] = $rawValue;
                    }
                }

                $handler = $route['handler'];
                $response = $handler($request, ...$args);
                if (!$response instanceof Response) {
                    $response = $handler(...$args);
                }

                return $response;
            }
        }

        if ($pathMatched) {
            $allowed = [];
            foreach ($this->routes as $route) {
                if (preg_match($route['regex'], $path) === 1) {
                    $allowed[] = $route['method'];
                    if ($route['method'] === 'GET') {
                        $allowed[] = 'HEAD';
                    }
                }
            }
            $allowed = array_values(array_unique($allowed));
            $headers = $allowed !== [] ? ['Allow' => implode(', ', $allowed)] : [];

            throw new HttpError(
                405,
                'method_not_allowed',
                'Метод запроса не поддерживается для этого маршрута',
                [],
                $headers
            );
        }

        throw new HttpError(404, 'not_found', 'Страница не найдена');
    }

    private static function normalizePath(string $path): string
    {
        $onlyPath = parse_url($path, PHP_URL_PATH);
        $target = is_string($onlyPath) && $onlyPath !== '' ? $onlyPath : '/';
        if ($target[0] !== '/') {
            $target = '/' . $target;
        }
        return $target === '/' ? '/' : rtrim($target, '/');
    }

    /**
     * @param array<int, string> $paramNames
     */
    private static function buildPattern(string $normalizedPath, array &$paramNames): string
    {
        $paramNames = [];
        $parts = preg_split('/(\{[a-zA-Z_][a-zA-Z0-9_]*\})/', $normalizedPath, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return preg_quote($normalizedPath, '#');
        }

        $pattern = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $part, $m) === 1) {
                $paramNames[] = $m[1];
                $pattern .= '([^/]+)';
            } else {
                $pattern .= preg_quote($part, '#');
            }
        }

        return $pattern;
    }
}