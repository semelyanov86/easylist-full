<?php

declare(strict_types=1);

namespace Tests\Feature\SecurityKey;

use App\Http\Requests\SecurityKey\SecurityKeyAssertionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Passkey;
use Tests\Support\FakeSecurityKey;
use Tests\TestCase;

class SecurityKeyChallengeTest extends TestCase
{
    use RefreshDatabase;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'passkeys.relying_party_id' => 'localhost',
            'passkeys.allowed_origins' => ['http://localhost'],
        ]);
    }

    public function test_options_require_pending_login(): void
    {
        $this->postJson(route('two-factor.security-key.options'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');
    }

    public function test_options_require_registered_security_key(): void
    {
        $user = User::factory()->create();

        $this->withSession(['login.id' => $user->id])
            ->postJson(route('two-factor.security-key.options'))
            ->assertUnprocessable();
    }

    public function test_options_allow_only_pending_users_keys_without_user_verification(): void
    {
        $user = User::factory()->withSecurityKey()->create();
        User::factory()->withSecurityKey()->create();
        $credentialId = $user->passkeys()->value('credential_id');

        $this->withSession(['login.id' => $user->id])
            ->postJson(route('two-factor.security-key.options'))
            ->assertOk()
            ->assertJsonPath('options.rpId', 'localhost')
            ->assertJsonPath('options.userVerification', 'discouraged')
            ->assertJsonCount(1, 'options.allowCredentials')
            ->assertJsonPath('options.allowCredentials.0.id', $credentialId);

        $this->assertIsString(session(SecurityKeyAssertionRequest::OPTIONS_SESSION_KEY));
    }

    public function test_authenticated_user_cannot_request_challenge(): void
    {
        $user = User::factory()->withSecurityKey()->create();

        $this->actingAs($user)
            ->postJson(route('two-factor.security-key.options'))
            ->assertRedirect();
    }

    public function test_password_then_security_key_logs_user_in(): void
    {
        [$user, $securityKey] = $this->userWithRegisteredSecurityKey();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ])->assertRedirect(route('two-factor.login'));

        $this->assertGuest();

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('two-factor.security-key.options'))->assertOk()->json('options');

        $this->postJson(route('two-factor.security-key.verify'), [
            'credential' => $securityKey->assert($options),
        ])
            ->assertOk()
            ->assertJsonPath('redirect', '/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertNull(session('login.id'));
        $this->assertNull(session('login.2fa_methods'));
        $this->assertNotNull($user->getRememberToken());

        /** @var Passkey $passkey */
        $passkey = $user->passkeys()->firstOrFail();
        $this->assertNotNull($passkey->getAttribute('last_used_at'));
    }

    public function test_security_key_of_another_user_is_rejected(): void
    {
        [$owner] = $this->userWithRegisteredSecurityKey();
        [, $foreignKey] = $this->userWithRegisteredSecurityKey();

        $this->withSession(['login.id' => $owner->id]);

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('two-factor.security-key.options'))->assertOk()->json('options');

        $this->postJson(route('two-factor.security-key.verify'), [
            'credential' => $foreignKey->assert($options),
        ])->assertUnprocessable()->assertJsonValidationErrors('credential');

        $this->assertGuest();
    }

    public function test_replayed_challenge_is_rejected(): void
    {
        [$user, $securityKey] = $this->userWithRegisteredSecurityKey();

        $this->withSession(['login.id' => $user->id]);

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('two-factor.security-key.options'))->assertOk()->json('options');
        $options['challenge'] = FakeSecurityKey::base64Url(random_bytes(32));

        $this->postJson(route('two-factor.security-key.verify'), [
            'credential' => $securityKey->assert($options),
        ])->assertUnprocessable();

        $this->assertGuest();
    }

    public function test_verify_without_issued_options_fails(): void
    {
        [$user, $securityKey] = $this->userWithRegisteredSecurityKey();

        $this->withSession(['login.id' => $user->id])
            ->postJson(route('two-factor.security-key.verify'), [
                'credential' => $securityKey->assert([
                    'rpId' => 'localhost',
                    'challenge' => FakeSecurityKey::base64Url(random_bytes(32)),
                ]),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');

        $this->assertGuest();
    }

    public function test_verify_validates_credential_payload(): void
    {
        $user = User::factory()->withSecurityKey()->create();

        $this->withSession(['login.id' => $user->id])
            ->postJson(route('two-factor.security-key.verify'), [
                'credential' => ['id' => 'invalid'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['credential.rawId', 'credential.type', 'credential.response']);
    }

    /**
     * Регистрирует виртуальный ключ через настройки и выходит из аккаунта.
     *
     * @return array{User, FakeSecurityKey}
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
