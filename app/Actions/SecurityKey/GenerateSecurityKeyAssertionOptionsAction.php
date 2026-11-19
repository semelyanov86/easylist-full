<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Models\User;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Passkeys;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * Параметры проверки аппаратного ключа на шаге двухфакторной аутентификации.
 *
 * Разрешены только ключи конкретного пользователя (allowCredentials),
 * user verification не требуется: это второй фактор после пароля.
 */
final readonly class GenerateSecurityKeyAssertionOptionsAction
{
    public function __construct(
        private GenerateVerificationOptions $verificationOptions,
    ) {}

    public function execute(User $user): PublicKeyCredentialRequestOptions
    {
        return PublicKeyCredentialRequestOptions::create(
            challenge: random_bytes(32),
            rpId: Passkeys::relyingPartyId(),
            allowCredentials: $this->verificationOptions->allowCredentials($user),
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_DISCOURAGED,
            timeout: Passkeys::timeout(),
        );
    }
}
