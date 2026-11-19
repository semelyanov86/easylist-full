<?php

declare(strict_types=1);

namespace Tests\Feature\SecurityKey;

use App\Http\Requests\SecurityKey\SecurityKeyRegistrationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passkeys\Passkey;
use Tests\Support\FakeSecurityKey;
use Tests\TestCase;

class SecurityKeyRegistrationTest extends TestCase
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

    public function test_options_require_authentication(): void
    {
        $this->postJson(route('security-keys.options'))->assertUnauthorized();
    }

    public function test_options_require_recent_password_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('security-keys.options'))
            ->assertStatus(423);
    }

    public function test_options_are_configured_for_second_factor_and_stored_as_json_string(): void
    {
        $user = User::factory()->withSecurityKey()->create();
        $existingCredentialId = $user->passkeys()->value('credential_id');

        $response = $this->confirmedSession($user)
            ->postJson(route('security-keys.options'))
            ->assertOk()
            ->assertJsonPath('options.rp.id', 'localhost')
            ->assertJsonPath('options.authenticatorSelection.residentKey', 'discouraged')
            ->assertJsonPath('options.authenticatorSelection.userVerification', 'discouraged')
            ->assertJsonPath('options.excludeCredentials.0.id', $existingCredentialId);

        $this->assertIsString($response->json('options.challenge'));
        // Параметры лежат в сессии строкой — совместимо с session.serialization = json
        $this->assertIsString(session(SecurityKeyRegistrationRequest::OPTIONS_SESSION_KEY));
    }

    public function test_user_can_register_security_key(): void
    {
        $user = User::factory()->create();
        $securityKey = new FakeSecurityKey();

        $this->confirmedSession($user);

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('security-keys.options'))->assertOk()->json('options');

        $this->postJson(route('security-keys.store'), [
            'name' => 'YubiKey 5 NFC',
            'credential' => $securityKey->attest($options),
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'YubiKey 5 NFC')
            ->assertJsonPath('last_used_at', null);

        $this->assertDatabaseHas('passkeys', [
            'user_id' => $user->id,
            'name' => 'YubiKey 5 NFC',
            'credential_id' => $securityKey->credentialId,
        ]);
        $this->assertNull(session(SecurityKeyRegistrationRequest::OPTIONS_SESSION_KEY));
    }

    public function test_registration_fails_when_challenge_does_not_match(): void
    {
        $user = User::factory()->create();
        $securityKey = new FakeSecurityKey();

        $this->confirmedSession($user);

        /** @var array<string, mixed> $options */
        $options = $this->postJson(route('security-keys.options'))->assertOk()->json('options');
        $options['challenge'] = FakeSecurityKey::base64Url(random_bytes(32));

        $this->postJson(route('security-keys.store'), [
            'name' => 'YubiKey',
            'credential' => $securityKey->attest($options),
        ])->assertUnprocessable();

        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_registration_fails_without_issued_options(): void
    {
        $user = User::factory()->create();
        $securityKey = new FakeSecurityKey();

        $this->confirmedSession($user)
            ->postJson(route('security-keys.store'), [
                'name' => 'YubiKey',
                'credential' => $securityKey->attest([
                    'rp' => ['id' => 'localhost'],
                    'challenge' => FakeSecurityKey::base64Url(random_bytes(32)),
                ]),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('credential');

        $this->assertDatabaseCount('passkeys', 0);
    }

    public function test_registration_validates_name_and_credential(): void
    {
        $user = User::factory()->create();

        $this->confirmedSession($user)
            ->postJson(route('security-keys.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'credential']);
    }

    public function test_store_requires_authentication(): void
    {
        $this->postJson(route('security-keys.store'))->assertUnauthorized();
    }

    public function test_destroy_requires_authentication(): void
    {
        $this->deleteJson(route('security-keys.destroy', 1))->assertUnauthorized();
    }

    public function test_user_can_delete_own_security_key(): void
    {
        $user = User::factory()->withSecurityKey()->create();
        /** @var Passkey $passkey */
        $passkey = $user->passkeys()->firstOrFail();

        $this->confirmedSession($user)
            ->deleteJson(route('security-keys.destroy', $passkey->getKey()))
            ->assertOk();

        $this->assertDatabaseMissing('passkeys', ['id' => $passkey->getKey()]);
    }

    public function test_user_cannot_delete_another_users_security_key(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->withSecurityKey()->create();
        /** @var Passkey $passkey */
        $passkey = $otherUser->passkeys()->firstOrFail();

        $this->confirmedSession($user)
            ->deleteJson(route('security-keys.destroy', $passkey->getKey()))
            ->assertNotFound();

        $this->assertDatabaseHas('passkeys', ['id' => $passkey->getKey()]);
    }

    public function test_deleting_nonexistent_security_key_returns_not_found(): void
    {
        $user = User::factory()->create();

        $this->confirmedSession($user)
            ->deleteJson(route('security-keys.destroy', 999))
            ->assertNotFound();
    }

    private function confirmedSession(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }
}
