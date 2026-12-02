<?php
declare(strict_types=1);

use Course\Http\Request;
use Course\Http\Response;
use Course\Http\Router;
use Course\Controller\AccountController;
use Course\Controller\AccountCatalogController;

return static function (Router $router, AccountController $accounts, AccountCatalogController $catalog): void {
    $router->add('GET', '/', static fn(Request $request): Response => $catalog->listing($request));
    $router->add('GET', '/items', static fn(Request $request): Response => $catalog->listing($request));
    $router->add('GET', '/items/new', static fn(Request $request): Response => $catalog->newForm());
    $router->add('GET', '/items/{id}', static fn(Request $request, int $id): Response => $catalog->show($id));
    $router->add('POST', '/items', static fn(Request $request): Response => $catalog->create($request));
    $router->add('POST', '/items/{id}/delete', static fn(Request $request, int $id): Response => $catalog->delete($request, $id));

    $router->add('GET', '/register', static fn(Request $request): Response => $accounts->registerForm($request));
    $router->add('POST', '/register', static fn(Request $request): Response => $accounts->register($request));
    $router->add('GET', '/login', static fn(Request $request): Response => $accounts->loginForm($request));
    $router->add('POST', '/login', static fn(Request $request): Response => $accounts->login($request));
    $router->add('POST', '/logout', static fn(Request $request): Response => $accounts->logout($request));
};