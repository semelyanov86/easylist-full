<?php

declare(strict_types=1);

namespace App\Http\Requests\SecurityKey;

use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * Подтверждение входа ключом безопасности на шаге 2FA (assertion).
 */
final class SecurityKeyAssertionRequest extends SecurityKeyCredentialRequest
{
    public const string OPTIONS_SESSION_KEY = 'security_key.assertion_options';

    public function assertionOptions(): PublicKeyCredentialRequestOptions
    {
        return WebAuthn::fromJson(
            $this->pullSerializedOptions(self::OPTIONS_SESSION_KEY),
            PublicKeyCredentialRequestOptions::class,
        );
    }
}
