<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Data\OAuthConsentData;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Passport\Client;
use Laravel\Passport\Contracts\AuthorizationViewResponse;
use Laravel\Passport\Scope;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inertia-страница согласия OAuth вместо Blade-шаблона Passport.
 *
 * Привязана обычным bind (новый экземпляр на запрос), поэтому параметры запроса
 * не переживают его под Octane.
 */
final class OAuthConsentViewResponse implements AuthorizationViewResponse
{
    /**
     * @var array<string, object|string|array<int, Scope>>
     */
    private array $parameters = [];

    /**
     * @param  array<string, object|string|array<int, Scope>>  $parameters
     */
    public function withParameters(array $parameters = []): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $client = $this->parameters['client'] ?? null;
        $user = $this->parameters['user'] ?? null;
        $authToken = $this->parameters['authToken'] ?? null;
        $scopes = $this->parameters['scopes'] ?? [];

        if (! $client instanceof Client || ! $user instanceof User || ! is_string($authToken) || ! is_array($scopes)) {
            throw new LogicException('Passport не передал параметры экрана согласия.');
        }

        $consent = OAuthConsentData::fromAuthorization(
            client: $client,
            userName: $user->name,
            userEmail: $user->email,
            scopes: array_values($scopes),
            requestedRedirectUri: $request->filled('redirect_uri') ? $request->string('redirect_uri')->toString() : null,
            authToken: $authToken,
            state: $request->filled('state') ? $request->string('state')->toString() : null,
        );

        return Inertia::render('oauth/Authorize', [
            'consent' => $consent,
            'csrfToken' => csrf_token(),
        ])->toResponse($request);
    }
}
