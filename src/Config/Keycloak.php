<?php

namespace Deron\CodeIgniterKeycloak\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Set these in .env (keycloak.clientId = crm-app, ...) or extend this class as
 * app/Config/Keycloak.php.
 */
class Keycloak extends BaseConfig
{
    /** Keycloak as the PHP server reaches it. */
    public string $baseUrl = 'http://localhost:8080';

    /** Keycloak as the browser reaches it, if different (e.g. PHP in Docker). */
    public string $publicBaseUrl = '';

    public string $realm = 'demo';

    public string $clientId = '';

    public string $clientSecret = '';

    /** Default: site_url('auth/keycloak/callback'). */
    public string $redirectUri = '';

    /** Where to land after login, unless the user was on their way somewhere else. */
    public string $home = '/';

    /**
     * The session key the app's own auth checks. After login the package stores the
     * user's id here, so code that already reads it keeps working.
     */
    public string $sessionUserKey = 'user_id';

    /** Bearer tokens (keycloakBearer filter) must be meant for this audience. */
    public string $apiAudience = 'deron-api';

    /**
     * The users table, as named arguments of Deron\Keycloak\UserTable, e.g.
     * ['table' => 'members', 'name' => 'full_name', 'emailVerifiedAt' => null].
     *
     * @var array<string, string|null>
     */
    public array $users = [];

    /** Database group for the users table. Default: the app's default group. */
    public ?string $dbGroup = null;

    // Admin login for `php spark keycloak:import-users`: a service-account client with
    // manage-users (recommended), or a master-realm admin user.
    public string $adminClientId = '';

    public string $adminClientSecret = '';

    public string $adminUsername = 'admin';

    public string $adminPassword = '';
}
