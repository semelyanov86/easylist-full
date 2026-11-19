<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Passkey;
use Webauthn\Exception\WebauthnException;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;

/**
 * Проверяет ответ ключа (attestation) и сохраняет его за пользователем.
 */
final readonly class RegisterSecurityKeyAction
{
    public function __construct(
        private StorePasskey $storePasskey,
    ) {}

    /**
     * @throws ValidationException ответ ключа не прошёл проверку
     */
    public function execute(
        User $user,
        string $name,
        PublicKeyCredential $credential,
        PublicKeyCredentialCreationOptions $options,
    ): Passkey {
        try {
            return ($this->storePasskey)($user, $name, $credential, $options);
        } catch (InvalidPasskeyException|WebauthnException) {
            // StorePasskey не перехватывает ошибки webauthn-lib (иначе был бы 500)
            throw ValidationException::withMessages([
                'credential' => 'Не удалось зарегистрировать ключ безопасности. Попробуйте ещё раз.',
            ]);
        }
    }
}
