<?php

namespace Deron\CodeIgniterKeycloak\Config;

use CodeIgniter\Config\BaseService;
use Deron\CodeIgniterKeycloak\KeycloakService;

class Services extends BaseService
{
    public static function keycloak(bool $getShared = true): KeycloakService
    {
        if ($getShared) {
            return static::getSharedInstance('keycloak');
        }

        return new KeycloakService(config('Keycloak'));
    }
}
