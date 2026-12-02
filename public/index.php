<?php
declare(strict_types=1);
ini_set('display_errors', '0');
$root = dirname(__DIR__);
try {
    if (!is_file($root . '/vendor/autoload.php')) throw new RuntimeException('Выполните composer install');
    require $root . '/vendor/autoload.php';
    $config = require $root . '/config.php';
    $variant = (require $root . '/data/variants.php')[$config['variant']] ?? throw new InvalidArgumentException('Вариант A/B/C');
    if (!is_file($root . '/config.local.php')) {
        throw new Course\Http\HttpError(503, 'setup_required', 'Скопируйте config.example.php в config.local.php');
    }
    Course\Security\Session::start($root . '/var/sessions');
    $pdo = Course\Infrastructure\Database::open(require $root . '/config.local.php');
    $factory = require $root . '/bootstrap.php';
    $basePath = '/practice_04/public';
    $request = Course\Http\Request::fromGlobals();
    $path = $request->path;
    if (str_starts_with($path, $basePath . '/index.php')) {
        $path = substr($path, strlen($basePath . '/index.php'));
    } elseif (str_starts_with($path, $basePath)) {
        $path = substr($path, strlen($basePath));
    }
    if ($path === '' || $path === false) {
        $path = '/';
    }
    if (isset($request->query['route']) && is_string($request->query['route']) && $request->query['route'] !== '') {
        $path = '/' . ltrim($request->query['route'], '/');
    }
    $request = new Course\Http\Request(
        $request->method,
        $path,
        $request->query,
        $request->form,
        $request->headers,
        $request->body
    );
    $response = $factory($variant, $pdo)->handle($request);
    if ($response->status >= 300 && $response->status < 400 && isset($response->headers['Location'])) {
        $loc = $response->headers['Location'];
        if (str_starts_with($loc, '/')) {
            $response = $response->withHeader('Location', $basePath . '/index.php?route=' . urlencode(ltrim($loc, '/')));
        }
    }
    if ($response->status >= 200 && $response->status < 300 && $response->body !== '') {
        $rewritten = preg_replace_callback(
            '#(href|action)=(["\'])(/[^"\']*)\2#i',
            static function (array $m) use ($basePath): string {
                $attr = $m[1];
                $quote = $m[2];
                $target = $m[3];
                if ($target === '/' || $target === '') {
                    return $attr . '=' . $quote . $basePath . '/index.php' . $quote;
                }
                if (strtolower($attr) === 'href' && preg_match('#\.(css|js|png|jpe?g|gif|svg|ico|webp|woff2?)(\?.*)?$#i', $target)) {
                    return $attr . '=' . $quote . $basePath . $target . $quote;
                }
                return $attr . '=' . $quote . $basePath . '/index.php?route=' . urlencode(ltrim($target, '/')) . $quote;
            },
            $response->body
        );
        if (is_string($rewritten)) {
            $response = new Course\Http\Response($response->status, $rewritten, $response->headers);
        }
    }
    $response->send($request->method);
} catch (Throwable $error) {
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        echo '<!doctype html><meta charset="utf-8"><title>Ошибка</title><h1>Ошибка</h1><pre>'
            . htmlspecialchars((string) $error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</pre>';
    }
}