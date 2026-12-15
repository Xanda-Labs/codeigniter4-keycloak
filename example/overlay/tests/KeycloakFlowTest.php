<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Deron\CodeIgniterKeycloak\KeycloakService;
use Firebase\JWT\JWT;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * deron/codeigniter4-keycloak inside a real CodeIgniter 4 app, with Keycloak faked:
 * routes, filters, session, linking against the app's users table, bearer tokens.
 */
final class KeycloakFlowTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $refresh = true;

    protected $namespace = null; // the app's users table and the package's keycloak_id migration

    private static ?OpenSSLAsymmetricKey $key = null;

    protected function setUp(): void
    {
        parent::setUp();
        self::$key ??= openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->db->table('users')->insert(['name' => 'Old Name', 'email' => 'alice@example.com', 'password' => password_hash('password', PASSWORD_BCRYPT)]);
    }

    public function test_a_guest_is_sent_to_keycloak(): void
    {
        $this->get('dashboard')->assertRedirectTo(site_url('auth/keycloak/redirect'));
    }

    public function test_redirect_starts_a_pkce_login(): void
    {
        $result = $this->get('auth/keycloak/redirect');

        $this->assertStringStartsWith(config('Keycloak')->baseUrl.'/realms/demo/protocol/openid-connect/auth?', $result->getRedirectUrl());
        $this->assertStringContainsString('code_challenge_method=S256', $result->getRedirectUrl());
        $this->assertArrayHasKey('verifier', $_SESSION['keycloak_oauth']);
    }

    public function test_callback_links_the_existing_user_and_signs_them_in(): void
    {
        $this->fakeKeycloak([self::json(['id_token' => $this->token(['aud' => 'ci4-example']), 'access_token' => 'at']), $this->jwks()]);

        $result = $this->withSession(['keycloak_oauth' => ['state' => 's1', 'verifier' => 'v1']])
            ->get('auth/keycloak/callback?state=s1&code=c1');

        $result->assertRedirectTo(site_url('dashboard'));
        $result->assertSessionHas('user_id', 1);
        $this->seeInDatabase('users', ['id' => 1, 'keycloak_id' => 'kc-alice', 'name' => 'Alice Admin']);
        $this->seeNumRecords(1, 'users', []);
    }

    public function test_callback_with_a_stale_state_starts_over(): void
    {
        $this->withSession(['keycloak_oauth' => ['state' => 's1', 'verifier' => 'v1']])
            ->get('auth/keycloak/callback?state=other&code=c1')
            ->assertRedirectTo(site_url('auth/keycloak/redirect'));
    }

    public function test_unverified_email_is_refused(): void
    {
        $this->fakeKeycloak([self::json(['id_token' => $this->token(['aud' => 'ci4-example', 'email_verified' => false]), 'access_token' => 'at']), $this->jwks()]);

        $this->withSession(['keycloak_oauth' => ['state' => 's1', 'verifier' => 'v1']])
            ->get('auth/keycloak/callback?state=s1&code=c1')
            ->assertStatus(403);
        $this->seeInDatabase('users', ['id' => 1, 'keycloak_id' => null]);
    }

    public function test_api_accepts_a_mobile_token_for_the_linked_user(): void
    {
        $this->fakeKeycloak([$this->jwks()]);

        $result = $this->withHeaders(['Authorization' => 'Bearer '.$this->token(['aud' => ['deron-api', 'account']])])
            ->get('api/me');

        $result->assertOK();
        $result->assertJSONFragment(['id' => 1, 'email' => 'alice@example.com', 'keycloak_id' => 'kc-alice']);
        $this->assertArrayNotHasKey('password', json_decode($result->getJSON(), true));
    }

    public function test_api_without_a_token_is_401(): void
    {
        $this->get('api/me')->assertStatus(401);
    }

    public function test_logout_ends_the_keycloak_session(): void
    {
        $result = $this->withSession(['user_id' => 1, 'keycloak_id_token' => 'idt'])->post('auth/keycloak/logout');

        $this->assertStringContainsString('/protocol/openid-connect/logout?client_id=ci4-example', $result->getRedirectUrl());
        $this->assertStringContainsString('id_token_hint=idt', $result->getRedirectUrl());
    }

    private function fakeKeycloak(array $responses): void
    {
        cache()->clean();
        $http = new Client(['handler' => HandlerStack::create(new MockHandler($responses))]);
        Services::injectMock('keycloak', new KeycloakService(config('Keycloak'), $http));
    }

    private function token(array $claims): string
    {
        return JWT::encode($claims + [
            'iss' => config('Keycloak')->baseUrl.'/realms/demo',
            'sub' => 'kc-alice',
            'email' => 'alice@example.com',
            'email_verified' => true,
            'name' => 'Alice Admin',
            'exp' => time() + 300,
        ], self::$key, 'RS256', 'k1');
    }

    private function jwks(): Response
    {
        $rsa = openssl_pkey_get_details(self::$key)['rsa'];
        $b64 = fn (string $v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');

        return self::json(['keys' => [['kid' => 'k1', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'n' => $b64($rsa['n']), 'e' => $b64($rsa['e'])]]]);
    }

    private static function json(array $body): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode($body));
    }
}
