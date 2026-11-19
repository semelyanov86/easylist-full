<?php

declare(strict_types=1);

namespace App\Http\Requests\SecurityKey;

use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialCreationOptions;

/**
 * Регистрация нового ключа безопасности (attestation).
 */
final class SecurityKeyRegistrationRequest extends SecurityKeyCredentialRequest
{
    public const string OPTIONS_SESSION_KEY = 'security_key.registration_options';

    /**
     * @return array<string, list<string>>
     */
    #[\Override]
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            ...parent::rules(),
        ];
    }

    public function name(): string
    {
        return $this->string('name')->trim()->value();
    }

    public function registrationOptions(): PublicKeyCredentialCreationOptions
    {
        return WebAuthn::fromJson(
            $this->pullSerializedOptions(self::OPTIONS_SESSION_KEY),
            PublicKeyCredentialCreationOptions::class,
        );
    }

    /**
     * @return array<string, string>
     */
    #[\Override]
    public function attributes(): array
    {
        return ['name' => 'название ключа'];
    }
}
