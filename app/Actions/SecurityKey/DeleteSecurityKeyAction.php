<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Models\User;
use Laravel\Passkeys\Actions\DeletePasskey;

/**
 * Удаляет ключ безопасности пользователя. Чужой или несуществующий ключ — 404.
 */
final readonly class DeleteSecurityKeyAction
{
    public function __construct(
        private DeletePasskey $deletePasskey,
    ) {}

    public function execute(User $user, int $securityKeyId): void
    {
        $passkey = $user->passkeys()->findOrFail($securityKeyId);

        ($this->deletePasskey)($user, $passkey);
    }
}
