<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', static fn () => redirect()->to(session()->get('user_id') ? '/demo' : '/login'));

foreach (glob(APPPATH . 'Config/Routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
}
