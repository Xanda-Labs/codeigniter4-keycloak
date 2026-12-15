<?php

namespace Deron\CodeIgniterKeycloak;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter `keycloak`: pages that need a signed-in user. Guests go to Keycloak and come
 * back to the page they asked for.
 *
 *     $routes->get('dashboard', 'Dashboard::index', ['filter' => 'keycloak']);
 */
class KeycloakAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session(service('keycloak')->settings->sessionUserKey) !== null) {
            return null;
        }

        if (strtolower($request->getMethod()) === 'get') {
            session()->set('keycloak_intended', (string) $request->getUri());
        }

        return redirect()->to(site_url('auth/keycloak/redirect'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
