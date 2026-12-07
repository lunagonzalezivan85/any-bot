<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$agentsFilter = ['filter' => ['auth', 'tenant', 'role:tenant_admin'], 'namespace' => 'App\Controllers\Agents'];

$routes->group('agents', $agentsFilter, static function ($routes) {
    $routes->get('/', 'AiAgentsController::index');
    $routes->post('/', 'AiAgentsController::create');
    $routes->post('(:num)', 'AiAgentsController::update/$1');
    $routes->post('(:num)/toggle', 'AiAgentsController::toggle/$1');
    $routes->post('(:num)/delete', 'AiAgentsController::delete/$1');

    $routes->get('keys', 'LlmKeysController::index');
    $routes->post('keys', 'LlmKeysController::create');
    $routes->post('keys/(:num)/toggle', 'LlmKeysController::toggle/$1');
    $routes->post('keys/(:num)/delete', 'LlmKeysController::delete/$1');

    $routes->get('sandbox', 'SandboxController::index');
    $routes->post('sandbox', 'SandboxController::send');
});

$routes->group('catalog', $agentsFilter, static function ($routes) {
    $routes->get('/', 'CatalogController::index');
    $routes->post('/', 'CatalogController::create');
    $routes->post('import', 'CatalogController::import');
    $routes->post('(:num)', 'CatalogController::update/$1');
    $routes->post('(:num)/toggle', 'CatalogController::toggle/$1');
    $routes->post('(:num)/delete', 'CatalogController::delete/$1');
});

$routes->group('knowledge', $agentsFilter, static function ($routes) {
    $routes->get('/', 'KnowledgeController::index');
    $routes->post('/', 'KnowledgeController::create');
    $routes->post('upload', 'KnowledgeController::upload');
    $routes->post('extract', 'KnowledgeController::extract');
    $routes->post('(:num)/approve', 'KnowledgeController::approve/$1');
    $routes->post('(:num)/delete', 'KnowledgeController::delete/$1');
});
