<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$salesFilter = ['filter' => ['auth', 'tenant']];

$routes->group('quotes', $salesFilter, static function ($routes) {
    $routes->get('/', 'Quotes::index');
    $routes->get('new', 'Quotes::create');
    $routes->post('/', 'Quotes::store');
    $routes->get('(:num)', 'Quotes::show/$1');
    $routes->post('(:num)/estado', 'Quotes::advance/$1');
    $routes->post('(:num)/send', 'Quotes::send/$1');
});

$routes->group('tickets', $salesFilter, static function ($routes) {
    $routes->get('/', 'Tickets::index');
    $routes->post('/', 'Tickets::store');
    $routes->get('(:num)', 'Tickets::show/$1');
    $routes->post('(:num)', 'Tickets::update/$1');
});

$routes->post('handoff/(:num)/toggle', 'Handoff::toggle/$1', $salesFilter);
