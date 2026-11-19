<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\SecurityKey\DeleteSecurityKeyAction;
use App\Actions\SecurityKey\GenerateSecurityKeyRegistrationOptionsAction;
use App\Actions\SecurityKey\RegisterSecurityKeyAction;
use App\Data\SecurityKeyData;
use App\Http\Controllers\Controller;
use App\Http\Requests\SecurityKey\SecurityKeyRegistrationRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Управление аппаратными ключами безопасности (второй фактор) в настройках.
 */
class SecurityKeyController extends Controller
{
    /**
     * Параметры для navigator.credentials.create().
     */
    public function options(Request $request, GenerateSecurityKeyRegistrationOptionsAction $generateOptions): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $options = $generateOptions->execute($user);

        $request->session()->put(SecurityKeyRegistrationRequest::OPTIONS_SESSION_KEY, WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    public function store(SecurityKeyRegistrationRequest $request, RegisterSecurityKeyAction $registerSecurityKey): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $passkey = $registerSecurityKey->execute(
            $user,
            $request->name(),
            $request->credential(),
            $request->registrationOptions(),
        );

        return response()->json(SecurityKeyData::fromPasskey($passkey), 201);
    }

    public function destroy(Request $request, int $securityKey, DeleteSecurityKeyAction $deleteSecurityKey): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $deleteSecurityKey->execute($user, $securityKey);

        return response()->json(['message' => 'Ключ удалён.']);
    }
}
