<?php

declare(strict_types=1);

namespace App\Actions\OAuth;

use App\Models\User;
use App\Support\OAuthClientLock;
use Laravel\Passport\AuthCode;
use Laravel\Passport\RefreshToken;

/**
 * Отзывает доступ приложения к аккаунту: удаляет все OAuth-токены пользователя для клиента.
 *
 * Токены удаляются, а не помечаются отозванными: guard Passport считает отсутствующий
 * токен отозванным, а «Подключено с» на странице настроек начинается с нового входа.
 * Отзыв идёт в транзакции под блокировкой клиента, общей с /oauth/token, чтобы параллельное
 * обновление токена не пережило его. Чужие и несуществующие клиенты — 404.
 */
final readonly class RevokeConnectedAppAction
{
    public function execute(User $user, string $clientId): void
    {
        OAuthClientLock::run($clientId, static function () use ($user, $clientId): void {
            $tokenIds = $user->oauthAccessTokens()->where('client_id', $clientId)->pluck('id');

            abort_if($tokenIds->isEmpty(), 404);

            RefreshToken::query()->whereIn('access_token_id', $tokenIds)->delete();
            AuthCode::query()->where('user_id', $user->id)->where('client_id', $clientId)->delete();
            $user->oauthAccessTokens()->where('client_id', $clientId)->delete();
        });
    }
}
