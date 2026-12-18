<?php

declare(strict_types=1);

namespace App\Http\Controllers\OAuth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Laravel\Passport\Client;
use Laravel\Passport\Contracts\AuthorizationViewResponse;
use Laravel\Passport\Exceptions\OAuthServerException;
use Laravel\Passport\Http\Controllers\AuthorizationController as PassportAuthorizationController;
use Laravel\Passport\Scope;
use League\OAuth2\Server\Exception\OAuthServerException as LeagueOAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Экран авторизации OAuth: только PKCE S256 и без автоматического одобрения.
 *
 * Passport сам одобряет запрос, если у клиента уже есть действующий токен пользователя.
 * Регистрация клиентов открыта (MCP), поэтому согласие спрашиваем при каждом входе:
 * пользователь всегда видит, какое приложение и на какой адрес получит доступ.
 */
final class AuthorizationController extends PassportAuthorizationController
{
    /**
     * Discovery объявляет только S256, а League по умолчанию принимает и plain,
     * при котором секрет PKCE передаётся в адресе открытым текстом.
     *
     * @throws OAuthServerException
     */
    #[\Override]
    public function authorize(
        ServerRequestInterface $psrRequest,
        Request $request,
        ResponseInterface $psrResponse,
        AuthorizationViewResponse $viewResponse,
    ): Response|AuthorizationViewResponse {
        // Параметры PKCE League берёт только из query-строки — проверяем там же.
        $query = $psrRequest->getQueryParams();
        $challenge = $query['code_challenge'] ?? null;

        if (($query['code_challenge_method'] ?? null) !== 'S256' || ! is_string($challenge) || $challenge === '') {
            throw new OAuthServerException(LeagueOAuthServerException::invalidRequest(
                'code_challenge_method',
                'PKCE is required: send code_challenge with code_challenge_method=S256.',
            ));
        }

        return parent::authorize($psrRequest, $request, $psrResponse, $viewResponse);
    }

    /**
     * @param  array<int, Scope>  $scopes
     */
    #[\Override]
    protected function hasGrantedScopes(Authenticatable $user, Client $client, array $scopes): bool
    {
        return false;
    }
}
