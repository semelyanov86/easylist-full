<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Laravel\Passport\Passport;
use Throwable;

/**
 * Общая блокировка выдачи и отзыва OAuth-токенов одного клиента.
 *
 * Passport проверяет refresh token (или код авторизации) и сохраняет новую пару токенов
 * отдельными шагами. Если отзыв доступа попадёт между ними, новая пара переживёт отзыв.
 * Эндпоинт /oauth/token и отзыв в настройках выполняются в транзакции, которая держит
 * строку клиента (SELECT ... FOR UPDATE): отзыв ждёт выдачу и удаляет уже выданные токены,
 * а выдача после отзыва не проходит проверку. Блокировка живёт до конца транзакции,
 * поэтому медленный запрос её не теряет, а упавший процесс не оставляет висеть.
 */
final class OAuthClientLock
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     *
     * @throws Throwable
     */
    public static function run(string $clientId, Closure $callback): mixed
    {
        $client = Passport::client();

        return $client->getConnection()->transaction(static function () use ($client, $clientId, $callback): mixed {
            $client->newQuery()->whereKey($clientId)->lockForUpdate()->first();

            return $callback();
        });
    }
}
