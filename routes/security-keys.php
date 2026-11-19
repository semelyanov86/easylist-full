<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\SecurityKeyChallengeController;
use App\Http\Controllers\Settings\SecurityKeyController;
use Illuminate\Support\Facades\Route;

// Управление ключами безопасности (второй фактор) — только после подтверждения пароля
Route::middleware(['auth', 'verified', 'password.confirm'])->group(function (): void {
    Route::post('settings/security-keys/options', [SecurityKeyController::class, 'options'])
        ->name('security-keys.options');

    Route::post('settings/security-keys', [SecurityKeyController::class, 'store'])
        ->name('security-keys.store');

    Route::delete('settings/security-keys/{securityKey}', [SecurityKeyController::class, 'destroy'])
        ->whereNumber('securityKey')
        ->name('security-keys.destroy');
});

// Шаг 2FA при входе: пользователь ещё не аутентифицирован, его id — в сессии (login.id)
Route::middleware(['guest', 'throttle:two-factor'])->group(function (): void {
    Route::post('two-factor-challenge/security-key/options', [SecurityKeyChallengeController::class, 'options'])
        ->name('two-factor.security-key.options');

    Route::post('two-factor-challenge/security-key', [SecurityKeyChallengeController::class, 'verify'])
        ->name('two-factor.security-key.verify');
});
