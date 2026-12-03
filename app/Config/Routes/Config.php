<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->group('config', [
    'namespace' => 'App\Controllers\Config',
    'filter'    => ['auth', 'tenant', 'role:tenant_admin'],
], static function ($routes) {
    $routes->get('/', 'IndexController::index');

    // Agentes
    $routes->get('agents', 'AgentsController::index');
    $routes->post('agents', 'AgentsController::create', [
        'filter' => ['auth', 'tenant', 'role:tenant_admin', 'plan:agentes'],
    ]);
    $routes->post('agents/(:num)/toggle', 'AgentsController::toggle/$1');

    // Etiquetas
    $routes->get('tags', 'TagsController::index');
    $routes->post('tags', 'TagsController::create');
    $routes->post('tags/(:num)/delete', 'TagsController::delete/$1');

    // Plantillas WhatsApp
    $routes->get('templates', 'TemplatesController::index');
    $routes->post('templates', 'TemplatesController::create');
    $routes->post('templates/(:num)', 'TemplatesController::update/$1');
    $routes->post('templates/(:num)/delete', 'TemplatesController::delete/$1');

    // Directorios locales
    $routes->get('directories', 'DirectoriesController::index');
    $routes->post('directories', 'DirectoriesController::create');
    $routes->post('directories/(:num)/toggle', 'DirectoriesController::toggle/$1');
});
