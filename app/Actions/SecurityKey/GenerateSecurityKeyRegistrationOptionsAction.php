<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Models\User;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\PublicKeyCredentialCreationOptions;

/**
 * Параметры регистрации аппаратного ключа (YubiKey и т.п.) как второго фактора.
 *
 * В отличие от passkey для входа без пароля: ключ не обязан быть discoverable
 * (не занимает слот resident key) и не требует PIN/биометрии — пароль уже
 * проверен первым фактором, ключу достаточно касания.
 */
final class GenerateSecurityKeyRegistrationOptionsAction extends GenerateRegistrationOptions
{
    public function execute(User $user): PublicKeyCredentialCreationOptions
    {
        return $this($user);
    }

    #[\Override]
    public function authenticatorSelection(): AuthenticatorSelectionCriteria
    {
        return AuthenticatorSelectionCriteria::create(
            authenticatorAttachment: AuthenticatorSelectionCriteria::AUTHENTICATOR_ATTACHMENT_NO_PREFERENCE,
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_DISCOURAGED,
            residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_DISCOURAGED,
        );
    }
}
