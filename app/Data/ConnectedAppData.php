<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonInterface;
use Laravel\Passport\Client;
use Spatie\LaravelData\Data;

/**
 * Подключённое приложение (OAuth-клиент MCP) для страницы настроек.
 */
final class ConnectedAppData extends Data
{
    public function __construct(
        public readonly string $client_id,
        public readonly string $name,
        public readonly ?string $redirect_host,
        public readonly ?string $granted_at,
        public readonly ?string $last_used_at,
    ) {}

    public static function fromClient(Client $client, ?CarbonInterface $grantedAt, ?CarbonInterface $lastUsedAt): self
    {
        /** @var string $clientId */
        $clientId = $client->getKey();

        /** @var list<string> $redirectUris */
        $redirectUris = $client->redirect_uris;
        $hosts = array_values(array_unique(array_filter(array_map(
            static fn (string $uri): ?string => parse_url($uri, PHP_URL_HOST) ?: null,
            $redirectUris,
        ))));

        return new self(
            client_id: $clientId,
            name: $client->name,
            redirect_host: count($hosts) === 1 ? $hosts[0] : null,
            granted_at: $grantedAt?->toIso8601String(),
            last_used_at: $lastUsedAt?->toIso8601String(),
        );
    }
}
