<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\OAuthClientLock;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Выдаёт токены на /oauth/token под блокировкой клиента, общей с отзывом доступа
 * в «Подключённых приложениях» (см. OAuthClientLock). Остальные маршруты Passport не трогает.
 */
final class SerializeOAuthTokenRequests
{
    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws Throwable
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Как League: client_id из тела запроса, а если его нет — из HTTP Basic.
        $clientId = $request->input('client_id') ?? $request->getUser();

        if (! $request->routeIs('passport.token') || ! is_string($clientId) || $clientId === '') {
            return $next($request);
        }

        return OAuthClientLock::run($clientId, static fn (): Response => $next($request));
    }
}
