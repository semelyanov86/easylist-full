<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Token;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пускает в MCP только с OAuth access token Passport, выданным с областью mcp:use,
 * и отмечает время его последнего использования.
 *
 * auth:api сам области не проверяет и принимает ещё transient-cookie Passport, у которой
 * нет отзываемого OAuth-доступа. last_used_at пишется не чаще раза в минуту на токен,
 * чтобы серия вызовов инструментов не превращалась в UPDATE на каждый запрос.
 */
final class EnsureMcpAccessToken
{
    private const int TOUCH_INTERVAL_SECONDS = 60;

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws AuthenticationException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('api');
        $token = $user instanceof User ? $user->currentOAuthToken() : null;

        if ($token === null) {
            throw new AuthenticationException('Unauthenticated.', ['api']);
        }

        if ($token->cant(Registrar::OAUTH_SCOPE)) {
            return response()->json(
                ['message' => 'Токен не даёт доступа к MCP: нужна область ' . Registrar::OAUTH_SCOPE . '.'],
                Response::HTTP_FORBIDDEN,
                ['WWW-Authenticate' => 'Bearer error="insufficient_scope", scope="' . Registrar::OAUTH_SCOPE . '"'],
            );
        }

        $this->touch($token);

        return $next($request);
    }

    /**
     * @param  AccessToken<mixed>  $token
     */
    private function touch(AccessToken $token): void
    {
        $now = Date::now();
        $threshold = $now->copy()->subSeconds(self::TOUCH_INTERVAL_SECONDS);

        Token::query()
            ->whereKey($token->oauth_access_token_id)
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('last_used_at')
                ->orWhere('last_used_at', '<', $threshold))
            ->toBase()
            ->update(['last_used_at' => $now]);
    }
}
