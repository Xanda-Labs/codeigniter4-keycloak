<?php

namespace Deron\CodeIgniterKeycloak\Config;

use Deron\CodeIgniterKeycloak\KeycloakAuthFilter;
use Deron\CodeIgniterKeycloak\KeycloakBearerFilter;

/** Auto-discovered: adds the package's filter aliases to the app's Config\Filters. */
class Registrar
{
    public static function Filters(): array
    {
        return ['aliases' => [
            'keycloak' => KeycloakAuthFilter::class,
            'keycloakBearer' => KeycloakBearerFilter::class,
        ]];
    }
}
