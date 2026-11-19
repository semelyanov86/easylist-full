<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_premium' => false,
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the user has premium status.
     */
    public function premium(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_premium' => true,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the user has TickTick integration configured.
     */
    public function withTickTick(string $token = 'ticktick-test-token', string $listId = 'ticktick-list-1'): static
    {
        return $this->state(fn (array $attributes) => [
            'ticktick_token' => $token,
            'ticktick_list_id' => $listId,
        ]);
    }

    /**
     * Пользователь с зарегистрированным аппаратным ключом безопасности (второй фактор).
     */
    public function withSecurityKey(string $name = 'Test Key'): static
    {
        return $this->afterCreating(function (User $user) use ($name): void {
            $credentialId = rtrim(strtr(base64_encode(Str::random(32)), '+/', '-_'), '=');

            $user->passkeys()->create([
                'name' => $name,
                'credential_id' => $credentialId,
                'credential' => [
                    'publicKeyCredentialId' => $credentialId,
                    'type' => 'public-key',
                    'transports' => ['usb'],
                    'attestationType' => 'none',
                    'aaguid' => '00000000-0000-0000-0000-000000000000',
                    'counter' => 0,
                ],
            ]);
        });
    }
}
