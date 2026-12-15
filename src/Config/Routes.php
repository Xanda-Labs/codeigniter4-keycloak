<?php

/**
 * Auto-discovered package routes.
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */
$routes->get('auth/keycloak/redirect', '\Deron\CodeIgniterKeycloak\KeycloakController::redirect', ['as' => 'keycloak.redirect']);
$routes->get('auth/keycloak/callback', '\Deron\CodeIgniterKeycloak\KeycloakController::callback', ['as' => 'keycloak.callback']);
$routes->post('auth/keycloak/logout', '\Deron\CodeIgniterKeycloak\KeycloakController::logout', ['as' => 'keycloak.logout']);
