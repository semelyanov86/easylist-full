<?php

declare(strict_types=1);

namespace App\Data;

use Carbon\CarbonInterface;
use Laravel\Passkeys\Passkey;
use Spatie\LaravelData\Data;

/**
 * Аппаратный ключ безопасности (второй фактор) для страницы настроек.
 */
final class SecurityKeyData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $authenticator,
        public readonly ?string $created_at,
        public readonly ?string $last_used_at,
    ) {}

    public static function fromPasskey(Passkey $passkey): self
    {
        /** @var int $id */
        $id = $passkey->getKey();
        /** @var string $name */
        $name = $passkey->getAttribute('name');
        /** @var string|null $authenticator */
        $authenticator = $passkey->getAttribute('authenticator');
        /** @var CarbonInterface|null $createdAt */
        $createdAt = $passkey->getAttribute('created_at');
        /** @var CarbonInterface|null $lastUsedAt */
        $lastUsedAt = $passkey->getAttribute('last_used_at');

        return new self(
            id: $id,
            name: $name,
            authenticator: $authenticator,
            created_at: $createdAt?->toIso8601String(),
            last_used_at: $lastUsedAt?->toIso8601String(),
        );
    }
}
