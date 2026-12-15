<?php

namespace Deron\CodeIgniterKeycloak;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Deron\Keycloak\KeycloakException;

/**
 * GET  auth/keycloak/redirect  → Keycloak's login page
 * GET  auth/keycloak/callback  → link the app user, start the app session
 * POST auth/keycloak/logout    → end the app session and the Keycloak session
 */
class KeycloakController extends Controller
{
    public function redirect(): ResponseInterface
    {
        // Keycloak returns to baseURL, and the state lives in that host's session cookie,
        // so a login started on another host (e.g. 127.0.0.1) restarts there.
        $appUrl = rtrim(config('App')->baseURL, '/');
        $uri = $this->request->getUri();
        if ($uri->getScheme().'://'.$uri->getAuthority() !== $appUrl) {
            return redirect()->to($appUrl.'/auth/keycloak/redirect');
        }

        $login = service('keycloak')->oidc()->authorizationUrl();
        session()->set('keycloak_oauth', ['state' => $login['state'], 'verifier' => $login['verifier']]);

        return redirect()->to($login['url']);
    }

    public function callback(): ResponseInterface
    {
        $keycloak = service('keycloak');
        $pending = session('keycloak_oauth');
        session()->remove('keycloak_oauth');

        try {
            $login = $keycloak->oidc()->exchange($this->request->getGet(), $pending);
            $user = $keycloak->linker()->link($login['claims']);
        } catch (KeycloakException $e) {
            return match ($e->getCode()) {
                // e.g. an email link opened in another browser: start over; Keycloak's session signs the user straight in.
                KeycloakException::INVALID_STATE => redirect()->to(site_url('auth/keycloak/redirect')),
                KeycloakException::UNVERIFIED_EMAIL => $this->response->setStatusCode(403)->setBody(esc($e->getMessage())),
                default => $this->response->setStatusCode(401)->setBody(esc($e->getMessage())),
            };
        }

        $settings = $keycloak->settings;
        $intended = session('keycloak_intended') ?? site_url($settings->home);

        session()->regenerate(true);
        session()->set([
            $settings->sessionUserKey => $user[$keycloak->users()->id],
            'keycloak_id_token' => $login['id_token'],
        ]);

        return redirect()->to($intended);
    }

    public function logout(): ResponseInterface
    {
        $idToken = session('keycloak_id_token');
        session()->destroy();

        // The post-logout URI must be allowed for the client in Keycloak.
        return redirect()->to(service('keycloak')->oidc()->logoutUrl($idToken, rtrim(config('App')->baseURL, '/').'/'));
    }
}
