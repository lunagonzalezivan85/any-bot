<?php

/** @var \CodeIgniter\Router\RouteCollection $routes */
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attemptLogin');
$routes->post('logout', 'AuthController::logout');
$routes->get('logout', 'AuthController::logout');

