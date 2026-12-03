<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->group('prospects', ['filter' => ['auth', 'tenant']], static function ($routes) {
    $routes->get('/', 'Prospects::index');
    $routes->get('create', 'Prospects::create');
    $routes->post('store', 'Prospects::store', ['filter' => ['auth', 'tenant', 'plan:prospectos']]);
    $routes->get('show/(:num)', 'Prospects::show/$1');
    $routes->get('edit/(:num)', 'Prospects::edit/$1');
    $routes->post('update/(:num)', 'Prospects::update/$1');
    $routes->post('delete/(:num)', 'Prospects::delete/$1');

    $routes->post('stage/(:num)', 'Prospects::changeStage/$1');
    $routes->post('assign/(:num)', 'Prospects::assignAgent/$1');
    $routes->post('tags/(:num)', 'Prospects::syncTags/$1');
    $routes->post('note/(:num)', 'Prospects::addNote/$1');

    $routes->get('import', 'ProspectsIO::importForm');
    $routes->post('import', 'ProspectsIO::import', ['filter' => ['auth', 'tenant', 'plan:prospectos']]);
    $routes->get('export', 'ProspectsIO::export');
});
