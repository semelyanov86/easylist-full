<?php

declare(strict_types=1);

namespace App\Actions\OAuth;

use App\Data\ConnectedAppData;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Laravel\Passport\Client;

/**
 * Приложения с действующим OAuth-доступом к аккаунту.
 *
 * Доступ действует, пока есть неотозванный access token, который ещё не истёк
 * или может быть обновлён действующим refresh token.
 */
final readonly class GetConnectedAppsQuery
{
    /**
     * Дата из агрегата SQL (min/max возвращают строку).
     */
    private static function date(mixed $value): ?CarbonInterface
    {
        return is_string($value) ? Date::parse($value) : null;
    }

    /**
     * @return list<ConnectedAppData>
     */
    public function execute(User $user): array
    {
        $now = Date::now();

        /** @var list<string> $clientIds */
        $clientIds = $user->oauthAccessTokens()
            ->where('revoked', false)
            ->where(fn (Builder $query): Builder => $query
                ->where('expires_at', '>', $now)
                ->orWhereHas('refreshToken', fn (Builder $refresh): Builder => $refresh
                    ->where('revoked', false)
                    ->where('expires_at', '>', $now)))
            ->distinct()
            ->pluck('client_id')
            ->all();

        if ($clientIds === []) {
            return [];
        }

        $rows = $user->oauthAccessTokens()
            ->whereIn('client_id', $clientIds)
            ->groupBy('client_id')
            ->selectRaw('client_id, min(created_at) as granted_at, max(last_used_at) as last_used_at')
            ->toBase()
            ->get();

        /** @var array<string, array{granted_at: ?CarbonInterface, last_used_at: ?CarbonInterface}> $usage */
        $usage = [];
        foreach ($rows as $row) {
            if (is_string($row->client_id)) {
                $usage[$row->client_id] = [
                    'granted_at' => self::date($row->granted_at),
                    'last_used_at' => self::date($row->last_used_at),
                ];
            }
        }

        return array_values(Client::query()
            ->whereKey($clientIds)
            ->get()
            ->map(static function (Client $client) use ($usage): ConnectedAppData {
                $clientId = $client->getKey();
                $clientUsage = is_string($clientId) ? $usage[$clientId] ?? null : null;

                return ConnectedAppData::fromClient($client, $clientUsage['granted_at'] ?? null, $clientUsage['last_used_at'] ?? null);
            })
            ->sortByDesc(fn (ConnectedAppData $app): string => $app->last_used_at ?? $app->granted_at ?? '')
            ->all());
    }
}
