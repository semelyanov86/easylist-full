<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\SecurityKey\GenerateSecurityKeyAssertionOptionsAction;
use App\Actions\SecurityKey\GetPendingTwoFactorUserAction;
use App\Actions\SecurityKey\VerifySecurityKeyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\SecurityKey\SecurityKeyAssertionRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Support\WebAuthn;

/**
 * Второй фактор входа: подтверждение аппаратным ключом после пароля.
 */
class SecurityKeyChallengeController extends Controller
{
    /**
     * Параметры для navigator.credentials.get() — только ключи этого пользователя.
     */
    public function options(
        Request $request,
        GetPendingTwoFactorUserAction $getPendingUser,
        GenerateSecurityKeyAssertionOptionsAction $generateOptions,
    ): JsonResponse {
        $user = $this->pendingUserWithSecurityKeys($request, $getPendingUser);

        $options = $generateOptions->execute($user);

        $request->session()->put(SecurityKeyAssertionRequest::OPTIONS_SESSION_KEY, WebAuthn::toJson($options));

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    /**
     * Проверяет подпись ключа и завершает вход.
     */
    public function verify(
        SecurityKeyAssertionRequest $request,
        GetPendingTwoFactorUserAction $getPendingUser,
        VerifySecurityKeyAction $verifySecurityKey,
        StatefulGuard $guard,
    ): JsonResponse {
        $user = $this->pendingUserWithSecurityKeys($request, $getPendingUser);

        $verifySecurityKey->execute($user, $request->credential(), $request->assertionOptions());

        $session = $request->session();

        $guard->login($user, (bool) $session->pull('login.remember', false));

        $session->forget(['login.id', 'login.2fa_methods']);
        $session->regenerate();

        /** @var string $home */
        $home = config('fortify.home', '/dashboard');

        return response()->json(['redirect' => $session->pull('url.intended', $home)]);
    }

    private function pendingUserWithSecurityKeys(Request $request, GetPendingTwoFactorUserAction $getPendingUser): User
    {
        $user = $getPendingUser->execute($request->session());

        if ($user === null || ! $user->hasPasskeysEnabled()) {
            throw ValidationException::withMessages([
                'credential' => 'Сессия входа истекла. Войдите заново.',
            ]);
        }

        return $user;
    }
}
