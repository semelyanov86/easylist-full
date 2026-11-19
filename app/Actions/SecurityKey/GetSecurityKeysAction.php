<?php

declare(strict_types=1);

namespace App\Actions\SecurityKey;

use App\Data\SecurityKeyData;
use App\Models\User;
use Laravel\Passkeys\Passkey;

final readonly class GetSecurityKeysAction
{
    /**
     * @return list<SecurityKeyData>
     */
    public function execute(User $user): array
    {
        return array_values($user->passkeys()
            ->latest('id')
            ->get()
            ->map(fn (Passkey $passkey): SecurityKeyData => SecurityKeyData::fromPasskey($passkey))
            ->all());
    }
}
