<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// auth/keycloak/redirect, /callback and /logout come from deron/codeigniter4-keycloak.
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'keycloak']);
$routes->get('api/me', 'Api::me', ['filter' => 'keycloakBearer']);
