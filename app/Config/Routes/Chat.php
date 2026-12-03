<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->group('chat', ['filter' => ['auth', 'tenant']], static function ($routes) {
    $routes->get('/', 'Chat::index');
    $routes->get('prospect/(:num)', 'Chat::prospect/$1');
    $routes->post('send', 'Chat::send');
    $routes->post('session/logout', 'Chat::logoutSession');
    $routes->get('session/status', 'Chat::sessionStatus');
    $routes->get('unread', 'Chat::unread');
});
