<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->get('demo', 'DemoController::index', ['filter' => ['auth', 'tenant']]);
