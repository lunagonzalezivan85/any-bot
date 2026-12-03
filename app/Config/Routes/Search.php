<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->group('search', ['filter' => ['auth', 'tenant']], static function ($routes) {
    $routes->get('/', 'Search::index');
    $routes->post('/', 'Search::create', ['filter' => ['auth', 'tenant', 'plan:busquedas']]);
    $routes->get('(:num)/status', 'Search::status/$1');
});

$routes->group('findings', ['filter' => ['auth', 'tenant']], static function ($routes) {
    $routes->get('/', 'Findings::index');
    $routes->get('(:num)', 'Findings::show/$1');
    $routes->post('convert', 'Findings::convert', ['filter' => ['auth', 'tenant', 'plan:prospectos']]);
    $routes->post('(:num)/convert', 'Findings::convertSingle/$1', ['filter' => ['auth', 'tenant', 'plan:prospectos']]);
});
