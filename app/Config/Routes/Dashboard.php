<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->get('dashboard', 'Dashboard::index', ['filter' => ['auth', 'tenant']]);

$routes->group('notifications', ['filter' => ['auth', 'tenant']], static function ($routes) {
    $routes->get('unread', 'Notifications::unread');
    $routes->post('read-all', 'Notifications::readAll');
});
