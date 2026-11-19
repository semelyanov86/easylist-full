<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Models\User;
use Illuminate\Contracts\Session\Session;

/**
 * Пользователь, прошедший первый фактор (пароль) и ожидающий второй.
 * Fortify кладёт его id в сессию под ключом login.id.
 */
final readonly class GetPendingTwoFactorUserAction
{
    public function execute(Session $session): ?User
    {
        $loginId = $session->get('login.id');

        if (! is_int($loginId) && ! is_string($loginId)) {
            return null;
        }

        return User::query()->find($loginId);
    }
}
