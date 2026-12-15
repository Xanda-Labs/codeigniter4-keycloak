<?php

namespace Deron\CodeIgniterKeycloak;

use Deron\CodeIgniterKeycloak\Config\Keycloak as Settings;
use Deron\Keycloak\CallbackCache;
use Deron\Keycloak\CodeIgniterPdo;
use Deron\Keycloak\KeycloakConfig;
use Deron\Keycloak\OidcClient;
use Deron\Keycloak\TokenVerifier;
use Deron\Keycloak\UserImporter;
use Deron\Keycloak\UserLinker;
use Deron\Keycloak\UserTable;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;

/**
 * service('keycloak'): builds the deron/keycloak-php objects from Config\Keycloak and the
 * app's database settings. After the keycloakBearer filter, $apiUser holds the API caller.
 */
class KeycloakService
{
    /** @var array<string, mixed>|null the user row of the current bearer-token request */
    public ?array $apiUser = null;

    private ?\PDO $pdo = null;

    private ?TokenVerifier $verifier = null;

    public function __construct(
        public readonly Settings $settings,
        private readonly ClientInterface $http = new Client(['timeout' => 10]),
    ) {
    }

    public function config(): KeycloakConfig
    {
        $s = $this->settings;

        return new KeycloakConfig(
            baseUrl: $s->baseUrl,
            realm: $s->realm,
            clientId: $s->clientId,
            clientSecret: $s->clientSecret !== '' ? $s->clientSecret : null,
            redirectUri: $s->redirectUri !== '' ? $s->redirectUri : site_url('auth/keycloak/callback'),
            publicBaseUrl: $s->publicBaseUrl !== '' ? $s->publicBaseUrl : null,
        );
    }

    public function oidc(): OidcClient
    {
        return new OidcClient($this->config(), $this->verifier(), $this->http);
    }

    public function verifier(): TokenVerifier
    {
        // CodeIgniter's cache isn't PSR-16; the realm keys are cached through it for an hour.
        return $this->verifier ??= new TokenVerifier($this->config(), $this->http, new CallbackCache(
            fn (string $key) => cache($key),
            fn (string $key, mixed $value, int $ttl) => cache()->save($key, $value, $ttl),
        ));
    }

    public function users(): UserTable
    {
        return new UserTable(...$this->settings->users);
    }

    public function linker(): UserLinker
    {
        return new UserLinker($this->pdo(), $this->users());
    }

    public function importer(): UserImporter
    {
        $s = $this->settings;

        return new UserImporter(
            db: $this->pdo(),
            config: $this->config(),
            adminClientId: $s->adminClientId !== '' ? $s->adminClientId : null,
            adminSecret: $s->adminClientId !== '' ? $s->adminClientSecret : $s->adminPassword,
            adminUsername: $s->adminClientId !== '' ? null : $s->adminUsername,
            users: $this->users(),
            http: $this->http,
        );
    }

    /** CodeIgniter's drivers aren't PDO, so open a PDO connection with the same settings. */
    public function pdo(): \PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        $database = config('Database');
        $group = $this->settings->dbGroup ?? (ENVIRONMENT === 'testing' ? 'tests' : $database->defaultGroup);
        $settings = $database->{$group};

        // Same rule as CodeIgniter's SQLite3 driver: a bare file name lives in WRITEPATH.
        if (strtolower($settings['DBDriver'] ?? '') === 'sqlite3'
            && $settings['database'] !== ':memory:' && ! str_contains($settings['database'], DIRECTORY_SEPARATOR)) {
            $settings['database'] = WRITEPATH.$settings['database'];
        }

        return $this->pdo = CodeIgniterPdo::connect($settings);
    }
}
