<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Exceptions\InvalidPasskeyException;
use Laravel\Passkeys\Passkey;
use Webauthn\Exception\WebauthnException;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialRequestOptions;

/**
 * Проверяет подпись ключа (assertion): ключ должен принадлежать пользователю,
 * а ответ — соответствовать выданному challenge. Обновляет счётчик и last_used_at.
 */
final readonly class VerifySecurityKeyAction
{
    public function __construct(
        private VerifyPasskey $verifyPasskey,
    ) {}

    /**
     * @throws ValidationException ключ не принадлежит пользователю или подпись неверна
     */
    public function execute(
        User $user,
        PublicKeyCredential $credential,
        PublicKeyCredentialRequestOptions $options,
    ): Passkey {
        try {
            return ($this->verifyPasskey)($credential, $options, $user);
        } catch (InvalidPasskeyException|WebauthnException) {
            throw ValidationException::withMessages([
                'credential' => 'Не удалось подтвердить вход ключом безопасности. Попробуйте ещё раз.',
            ]);
        }
    }
}
