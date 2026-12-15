<?php

namespace Deron\CodeIgniterKeycloak;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Deron\Keycloak\KeycloakException;

/**
 * Filter `keycloakBearer`: API routes that mobile apps call with a Keycloak access token.
 * Verifies it, links it to the app user (same rule as the web login) and leaves that
 * user in service('keycloak')->apiUser.
 *
 *     $routes->get('api/me', 'Api::me', ['filter' => 'keycloakBearer']);
 */
class KeycloakBearerFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $keycloak = service('keycloak');

        if (! preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $m)) {
            return $this->deny(401, 'A Keycloak access token is required.');
        }

        try {
            $keycloak->apiUser = $keycloak->linker()->link($keycloak->verifier()->verify($m[1], $keycloak->settings->apiAudience));
        } catch (KeycloakException $e) {
            return $this->deny($e->getCode() === KeycloakException::UNVERIFIED_EMAIL ? 403 : 401, $e->getMessage());
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function deny(int $status, string $message): ResponseInterface
    {
        return service('response')->setStatusCode($status)
            ->setHeader('WWW-Authenticate', 'Bearer realm="keycloak"')
            ->setJSON(['message' => $message]);
    }
}
