<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->group(
    'superadmin',
    ['filter' => ['auth', 'role:superadmin'], 'namespace' => 'App\Controllers\Superadmin'],
    static function ($routes): void {
        $routes->get('/', 'DashboardController::index');

        $routes->get('tenants', 'TenantsController::index');
        $routes->get('tenants/new', 'TenantsController::new');
        $routes->post('tenants', 'TenantsController::create');
        $routes->get('tenants/(:num)/edit', 'TenantsController::edit/$1');
        $routes->post('tenants/(:num)/update', 'TenantsController::update/$1');
        $routes->post('tenants/(:num)/toggle', 'TenantsController::toggleStatus/$1');
        $routes->post('tenants/(:num)/delete', 'TenantsController::delete/$1');

        $routes->get('plans', 'PlansController::index');
        $routes->get('plans/new', 'PlansController::new');
        $routes->post('plans', 'PlansController::create');
        $routes->get('plans/(:num)/edit', 'PlansController::edit/$1');
        $routes->post('plans/(:num)/update', 'PlansController::update/$1');
        $routes->post('plans/(:num)/delete', 'PlansController::delete/$1');
    }
);
