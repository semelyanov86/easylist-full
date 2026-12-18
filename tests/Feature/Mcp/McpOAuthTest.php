<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Models\User;
use App\Providers\OAuthServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Client;
use Laravel\Passport\Passport;
use Laravel\Passport\Token;
use PHPUnit\Framework\Attributes\DataProvider;
use PragmaRX\Google2FA\Google2FA;
use Tests\Support\FakeSecurityKey;
use Tests\Support\UsesPassportKeys;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * OAuth 2.1 для /mcp: discovery, динамическая регистрация, вход через Fortify с 2FA,
 * экран согласия, обмен кода с PKCE и вызов инструмента по выданному токену.
 */
class McpOAuthTest extends TestCase
{
    use RefreshDatabase;
    use UsesPassportKeys;

    private const string CLAUDE_CALLBACK = 'https://claude.ai/api/mcp/auth_callback';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->usePassportKeys();

        config([
            'passkeys.relying_party_id' => 'localhost',
            'passkeys.allowed_origins' => ['http://localhost'],
        ]);
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function authorizationWithoutS256(): iterable
    {
        yield 'plain' => [['code_challenge' => 'plain-verifier-used-as-challenge-1234567890123', 'code_challenge_method' => 'plain']];
        yield 'метод не указан' => [['code_challenge' => 'plain-verifier-used-as-challenge-1234567890123']];
        yield 'без PKCE' => [[]];
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function redirectUris(): iterable
    {
        yield 'https' => ['https://client.example.com/callback', true];
        yield 'http на localhost' => ['http://localhost:33418/callback', true];
        yield 'http на 127.0.0.1' => ['http://127.0.0.1:8080/callback', true];
        yield 'http на внешний адрес' => ['http://client.example.com/callback', false];
    }

    public function test_protected_resource_metadata_points_to_this_server(): void
    {
        $this->getJson('/.well-known/oauth-protected-resource/mcp')
            ->assertOk()
            ->assertJson([
                'resource' => url('/mcp'),
                'authorization_servers' => [url('/')],
                'scopes_supported' => ['mcp:use'],
            ]);
    }

    public function test_authorization_server_metadata_requires_pkce_s256(): void
    {
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()
            ->assertJson([
                'issuer' => url('/'),
                'authorization_endpoint' => route('passport.authorizations.authorize'),
                'token_endpoint' => route('passport.token'),
                'registration_endpoint' => route('mcp.oauth.register'),
                'code_challenge_methods_supported' => ['S256'],
                'scopes_supported' => ['mcp:use'],
            ]);
    }

    public function test_client_registers_dynamically_as_public_client(): void
    {
        $clientId = $this->registerClient();

        $client = Client::query()->findOrFail($clientId);

        $this->assertSame('Claude', $client->name);
        $this->assertSame([self::CLAUDE_CALLBACK], $client->redirect_uris);
        $this->assertFalse($client->confidential());
    }

    public function test_mcp_without_token_returns_401_with_resource_metadata(): void
    {
        $this->postJson('/mcp', $this->rpc('tools/list'), $this->mcpHeaders())
            ->assertUnauthorized()
            ->assertHeader(
                'WWW-Authenticate',
                'Bearer realm="mcp", resource_metadata="' . url('/.well-known/oauth-protected-resource/mcp') . '"',
            );
    }

    public function test_mcp_rejects_sanctum_token(): void
    {
        $user = User::factory()->create();
        $sanctumToken = $user->createToken('rest')->plainTextToken;

        $this->withToken($sanctumToken)
            ->postJson('/mcp', $this->rpc('tools/list'), $this->mcpHeaders())
            ->assertUnauthorized();
    }

    public function test_mcp_rejects_oauth_token_without_mcp_scope(): void
    {
        Passport::tokensCan([Registrar::OAUTH_SCOPE => 'MCP', 'profile' => 'Профиль']);

        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'profile-only', scope: 'profile');

        $this->actingAs($user);
        $tokens = $this->exchangeCode($clientId, $this->approveConsent($authorizeUrl, $clientId, 'profile-only'), $verifier);

        $this->callTool($tokens['access_token'], 'get-me')
            ->assertForbidden()
            ->assertHeader('WWW-Authenticate', 'Bearer error="insufficient_scope", scope="mcp:use"');
    }

    /**
     * Пользователь guard api без OAuth access token (например, transient-cookie Passport) в MCP не попадает.
     */
    public function test_mcp_rejects_api_user_without_oauth_access_token(): void
    {
        $this->actingAs(User::factory()->create(), 'api')
            ->postJson('/mcp', $this->rpc('tools/list'), $this->mcpHeaders())
            ->assertUnauthorized();
    }

    public function test_client_that_omits_scope_gets_mcp_scope_by_default(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'default-scope', scope: null);

        $this->actingAs($user);
        $tokens = $this->exchangeCode($clientId, $this->approveConsent($authorizeUrl, $clientId, 'default-scope'), $verifier);

        $this->callTool($tokens['access_token'], 'get-me')->assertOk()->assertJsonPath('result.isError', false);
    }

    /**
     * Discovery объявляет только S256: plain и запрос без PKCE отклоняются до экрана согласия.
     *
     * @param  array<string, string>  $pkce
     */
    #[DataProvider('authorizationWithoutS256')]
    public function test_authorization_requires_pkce_s256(array $pkce): void
    {
        $clientId = $this->registerClient();

        $this->actingAs(User::factory()->create())
            ->get(route('passport.authorizations.authorize', [
                'client_id' => $clientId,
                'redirect_uri' => self::CLAUDE_CALLBACK,
                'response_type' => 'code',
                'scope' => 'mcp:use',
                'state' => 'pkce',
                ...$pkce,
            ]))
            ->assertBadRequest()
            ->assertJsonPath('error', 'invalid_request');
    }

    /**
     * Регистрация открыта, но код авторизации по открытому http уходит только на этот же компьютер.
     */
    #[DataProvider('redirectUris')]
    public function test_registration_accepts_http_callback_only_on_loopback(string $redirectUri, bool $accepted): void
    {
        $response = $this->postJson('/oauth/register', ['client_name' => 'Client', 'redirect_uris' => [$redirectUri]]);

        if ($accepted) {
            $response->assertCreated();
        } else {
            $response->assertBadRequest()->assertJsonPath('error', 'invalid_redirect_uri');
        }
    }

    public function test_full_flow_with_password_and_totp_reaches_tool_call(): void
    {
        $user = User::factory()->create();
        $secret = resolve(TwoFactorAuthenticationProvider::class)->generateSecretKey();
        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt((string) json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'state-totp');

        $this->get($authorizeUrl)->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));

        $this->post(route('two-factor.login.store'), ['code' => resolve(Google2FA::class)->getCurrentOtp($secret)])
            ->assertRedirect($authorizeUrl);

        $code = $this->approveConsent($authorizeUrl, $clientId, 'state-totp');
        $tokens = $this->exchangeCode($clientId, $code, $verifier);

        $this->callTool($tokens['access_token'], 'get-me')
            ->assertOk()
            ->assertJsonPath('result.isError', false)
            ->assertSee($user->email);

        $token = Token::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotNull($token->getAttribute('last_used_at'));
    }

    public function test_full_flow_with_password_and_security_key_returns_to_consent(): void
    {
        [$user, $securityKey] = $this->userWithRegisteredSecurityKey();

        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'state-key');

        $this->get($authorizeUrl)->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('two-factor.security-key.options'))->assertOk()->json('options');

        $this->postJson(route('two-factor.security-key.verify'), ['credential' => $securityKey->assert($options)])
            ->assertOk()
            ->assertJsonPath('redirect', $authorizeUrl);

        $code = $this->approveConsent($authorizeUrl, $clientId, 'state-key');
        $tokens = $this->exchangeCode($clientId, $code, $verifier);

        $this->callTool($tokens['access_token'], 'get-me')
            ->assertOk()
            ->assertSee($user->email);
    }

    public function test_consent_screen_shows_client_and_redirect_host(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [, $authorizeUrl] = $this->authorizeUrl($clientId, 'state-view');

        $this->actingAs($user)
            ->get($authorizeUrl)
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('oauth/Authorize')
                ->where('consent.client_id', $clientId)
                ->where('consent.client_name', 'Claude')
                ->where('consent.redirect_host', 'claude.ai')
                ->where('consent.redirect_uri', self::CLAUDE_CALLBACK)
                ->where('consent.state', 'state-view')
                ->where('consent.user_email', $user->email)
                ->has('consent.auth_token')
                ->has('consent.scopes', 1)
                ->has('csrfToken'));
    }

    public function test_consent_is_asked_again_although_client_already_has_token(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'first');

        $this->actingAs($user);
        $this->exchangeCode($clientId, $this->approveConsent($authorizeUrl, $clientId, 'first'), $verifier);

        [, $secondUrl] = $this->authorizeUrl($clientId, 'second');

        $this->get($secondUrl)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('oauth/Authorize'));
    }

    public function test_denied_consent_redirects_with_access_denied(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [, $authorizeUrl] = $this->authorizeUrl($clientId, 'state-deny');

        $authToken = $this->consentAuthToken($this->actingAs($user)->get($authorizeUrl)->assertOk());

        $location = $this->delete(route('passport.authorizations.deny'), [
            'state' => 'state-deny',
            'client_id' => $clientId,
            'auth_token' => $authToken,
        ])->assertRedirect()->headers->get('Location');

        $this->assertIsString($location);
        $this->assertStringStartsWith(self::CLAUDE_CALLBACK . '?', $location);
        $this->assertStringContainsString('error=access_denied', $location);
        $this->assertSame(0, Token::query()->count());
    }

    public function test_tokens_have_short_access_and_rotating_refresh_lifetime(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'ttl');

        $this->actingAs($user);
        $tokens = $this->exchangeCode($clientId, $this->approveConsent($authorizeUrl, $clientId, 'ttl'), $verifier);

        $this->assertSame(OAuthServiceProvider::ACCESS_TOKEN_TTL_HOURS * 3600, $tokens['expires_in']);

        $refreshed = $this->post(route('passport.token'), [
            'grant_type' => 'refresh_token',
            'refresh_token' => $tokens['refresh_token'],
            'client_id' => $clientId,
        ])->assertOk()->json();

        $this->assertIsArray($refreshed);
        $this->assertNotSame($tokens['refresh_token'], $refreshed['refresh_token']);

        $this->post(route('passport.token'), [
            'grant_type' => 'refresh_token',
            'refresh_token' => $tokens['refresh_token'],
            'client_id' => $clientId,
        ])->assertBadRequest();
    }

    public function test_passport_token_is_rejected_by_rest_api_and_sanctum_still_works(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'rest');

        $this->actingAs($user);
        $tokens = $this->exchangeCode($clientId, $this->approveConsent($authorizeUrl, $clientId, 'rest'), $verifier);
        Auth::logout();
        $this->app['auth']->forgetGuards();

        $this->withToken($tokens['access_token'])
            ->getJson('/api/v1/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $sanctumToken = $user->createToken('rest')->plainTextToken;

        $this->withToken($sanctumToken)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.attributes.email', $user->email);
    }

    public function test_connected_app_is_listed_and_revocation_blocks_mcp_and_refresh(): void
    {
        $user = User::factory()->create();
        $clientId = $this->registerClient();
        [$verifier, $authorizeUrl] = $this->authorizeUrl($clientId, 'revoke');

        $this->actingAs($user);
        $tokens = $this->exchangeCode($clientId, $this->approveConsent($authorizeUrl, $clientId, 'revoke'), $verifier);
        $this->callTool($tokens['access_token'], 'get-me')->assertOk()->assertJsonPath('result.isError', false);

        $this->app['auth']->forgetGuards();
        $this->actingAs($user)
            ->get(route('connected-apps.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('settings/ConnectedApps')
                ->where('mcpUrl', route('mcp'))
                ->has('apps', 1)
                ->where('apps.0.client_id', $clientId)
                ->where('apps.0.name', 'Claude')
                ->where('apps.0.redirect_host', 'claude.ai')
                ->whereType('apps.0.granted_at', 'string')
                ->whereType('apps.0.last_used_at', 'string'));

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->delete(route('connected-apps.destroy', $clientId))->assertNotFound();

        $this->actingAs($user)
            ->delete(route('connected-apps.destroy', $clientId))
            ->assertRedirect(route('connected-apps.index'));

        $this->assertDatabaseMissing('oauth_access_tokens', ['user_id' => $user->id, 'client_id' => $clientId]);
        $this->actingAs($user)->get(route('connected-apps.index'))
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('apps', 0));

        Auth::logout();
        $this->callTool($tokens['access_token'], 'get-me')->assertUnauthorized();
        $this->post(route('passport.token'), [
            'grant_type' => 'refresh_token',
            'refresh_token' => $tokens['refresh_token'],
            'client_id' => $clientId,
        ])->assertBadRequest();
    }

    public function test_connected_apps_page_requires_authentication(): void
    {
        $this->get(route('connected-apps.index'))->assertRedirect(route('login'));
    }

    /**
     * Регистрирует публичного клиента так же, как это делает коннектор claude.ai.
     */
    private function registerClient(): string
    {
        $clientId = $this->postJson('/oauth/register', [
            'client_name' => 'Claude',
            'redirect_uris' => [self::CLAUDE_CALLBACK],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
        ])->assertCreated()->json('client_id');

        $this->assertIsString($clientId);

        return $clientId;
    }

    /**
     * @return array{0: string, 1: string} code_verifier и URL авторизации
     */
    private function authorizeUrl(string $clientId, string $state, ?string $scope = 'mcp:use'): array
    {
        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        // Параметры по алфавиту: в url.intended Laravel сохраняет URL с отсортированной query-строкой.
        $url = route('passport.authorizations.authorize', array_filter([
            'client_id' => $clientId,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            'redirect_uri' => self::CLAUDE_CALLBACK,
            'response_type' => 'code',
            'scope' => $scope,
            'state' => $state,
        ], static fn (?string $value): bool => $value !== null));

        return [$verifier, $url];
    }

    /**
     * Открывает экран согласия, нажимает «Разрешить» и возвращает код авторизации.
     */
    private function approveConsent(string $authorizeUrl, string $clientId, string $state): string
    {
        $page = $this->get($authorizeUrl)
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->component('oauth/Authorize'));

        $authToken = $this->consentAuthToken($page);

        $location = $this->post(route('passport.authorizations.approve'), [
            'state' => $state,
            'client_id' => $clientId,
            'auth_token' => $authToken,
        ])->assertRedirect()->headers->get('Location');

        $this->assertIsString($location);
        $this->assertStringStartsWith(self::CLAUDE_CALLBACK . '?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertSame($state, $query['state'] ?? null);
        $this->assertIsString($query['code'] ?? null);

        return $query['code'];
    }

    /**
     * @return array{access_token: string, refresh_token: string, expires_in: int}
     */
    private function exchangeCode(string $clientId, string $code, string $verifier): array
    {
        $tokens = $this->post(route('passport.token'), [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'redirect_uri' => self::CLAUDE_CALLBACK,
            'code' => $code,
            'code_verifier' => $verifier,
        ])->assertOk()->json();

        $this->assertIsArray($tokens);
        $this->assertIsString($tokens['access_token'] ?? null);
        $this->assertIsString($tokens['refresh_token'] ?? null);
        $this->assertIsInt($tokens['expires_in'] ?? null);

        /** @var array{access_token: string, refresh_token: string, expires_in: int} $tokens */
        return $tokens;
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function consentAuthToken(TestResponse $response): string
    {
        $authToken = data_get($response->viewData('page'), 'props.consent.auth_token');
        $this->assertIsString($authToken);

        return $authToken;
    }

    /**
     * @return TestResponse<Response>
     */
    private function callTool(string $accessToken, string $tool): TestResponse
    {
        $this->app['auth']->forgetGuards();

        $response = $this->withToken($accessToken)->postJson(
            '/mcp',
            $this->rpc('tools/call', ['name' => $tool, 'arguments' => []]),
            $this->mcpHeaders(),
        );

        // auth:api переключает guard по умолчанию; следующие запросы теста снова идут через сессию (web).
        $this->withoutToken();
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');

        return $response;
    }

    /**
     * @param  array<string, string|array<string, string>>  $params
     * @return array<string, string|int|array<string, string|array<string, string>>>
     */
    private function rpc(string $method, array $params = []): array
    {
        return ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params];
    }

    /**
     * @return array<string, string>
     */
    private function mcpHeaders(): array
    {
        return [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-06-18',
        ];
    }

    /**
     * @return array{0: User, 1: FakeSecurityKey}
     */
    private function userWithRegisteredSecurityKey(): array
    {
        $user = User::factory()->create();
        $securityKey = new FakeSecurityKey();

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('security-keys.options'))->assertOk()->json('options');

        $this->postJson(route('security-keys.store'), [
            'name' => 'YubiKey',
            'credential' => $securityKey->attest($options),
        ])->assertCreated();

        Auth::logout();
        $this->flushSession();

        return [$user, $securityKey];
    }
}
