<?php

declare(strict_types=1);

namespace App\Data;

use Laravel\Passport\Client;
use Laravel\Passport\Scope;
use Spatie\LaravelData\Data;

/**
 * Данные экрана согласия OAuth: какое приложение, куда вернётся код и какой доступ получит.
 */
final class OAuthConsentData extends Data
{
    /**
     * @param  list<string>  $scopes  описания запрошенных прав
     */
    public function __construct(
        public readonly string $client_id,
        public readonly string $client_name,
        public readonly string $redirect_uri,
        public readonly string $redirect_host,
        public readonly array $scopes,
        public readonly string $user_name,
        public readonly string $user_email,
        public readonly string $auth_token,
        public readonly ?string $state,
    ) {}

    /**
     * @param  list<Scope>  $scopes
     */
    public static function fromAuthorization(
        Client $client,
        string $userName,
        string $userEmail,
        array $scopes,
        ?string $requestedRedirectUri,
        string $authToken,
        ?string $state,
    ): self {
        /** @var list<string> $registeredUris */
        $registeredUris = $client->redirect_uris;
        $redirectUri = $requestedRedirectUri ?? ($registeredUris[0] ?? '');

        /** @var string $clientId */
        $clientId = $client->getKey();

        return new self(
            client_id: $clientId,
            client_name: $client->name,
            redirect_uri: $redirectUri,
            redirect_host: self::displayHost($redirectUri),
            scopes: array_map(static fn (Scope $scope): string => $scope->description, $scopes),
            user_name: $userName,
            user_email: $userEmail,
            auth_token: $authToken,
            state: $state,
        );
    }

    /**
     * Хост (с портом) адреса возврата; для кастомных схем приложений — сама схема.
     */
    private static function displayHost(string $uri): string
    {
        $host = parse_url($uri, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            $scheme = parse_url($uri, PHP_URL_SCHEME);

            return is_string($scheme) ? $scheme . '://' : $uri;
        }

        $port = parse_url($uri, PHP_URL_PORT);

        return is_int($port) ? $host . ':' . $port : $host;
    }
}
