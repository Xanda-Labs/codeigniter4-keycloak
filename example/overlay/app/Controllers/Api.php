<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class Api extends BaseController
{
    /** GET api/me with a Keycloak access token (e.g. from the Expo example). */
    public function me(): ResponseInterface
    {
        $user = service('keycloak')->apiUser;
        unset($user['password']);

        return $this->response->setJSON($user);
    }
}
