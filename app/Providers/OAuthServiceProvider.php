<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Controllers\OAuth\AuthorizationController;
use App\Http\Controllers\OAuth\ClientRegistrationController;
use App\Http\Responses\OAuthConsentViewResponse;
use Carbon\CarbonInterval;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Contracts\AuthorizationViewResponse;
use Laravel\Passport\Http\Controllers\AuthorizationController as PassportAuthorizationController;
use Laravel\Passport\Passport;

/**
 * OAuth 2.1 для MCP-эндпоинта /mcp (Laravel Passport + laravel/mcp).
 *
 * Клиенты (claude.ai, Claude Code) регистрируются динамически и получают токен
 * по authorization code + PKCE после обычного входа Fortify (пароль и второй фактор)
 * и явного согласия пользователя.
 */
final class OAuthServiceProvider extends ServiceProvider
{
    /**
     * Access token живёт сутки: украденный токен быстро теряет силу, а отзыв
     * в настройках действует сразу (guard проверяет отзыв в БД на каждом запросе).
     */
    public const int ACCESS_TOKEN_TTL_HOURS = 24;

    /**
     * Refresh token живёт 90 дней и ротируется при каждом обновлении, поэтому
     * активный коннектор не требует повторного входа с YubiKey, а заброшенный
     * через 90 дней без использования теряет доступ сам.
     */
    public const int REFRESH_TOKEN_TTL_DAYS = 90;

    /**
     * Лимит запросов к OAuth-эндпоинтам (регистрация, authorize, token) с одного IP в минуту.
     */
    private const int OAUTH_REQUESTS_PER_MINUTE = 30;

    /**
     * Лимит вызовов MCP-эндпоинта одним пользователем в минуту.
     */
    private const int MCP_REQUESTS_PER_MINUTE = 120;

    #[\Override]
    public function register(): void
    {
        // Device flow не нужен: клиенты MCP используют authorization code + PKCE.
        Passport::$deviceCodeGrantEnabled = false;

        // Обычный bind, а не singleton: ответ хранит параметры конкретного запроса (Octane).
        $this->app->bind(AuthorizationViewResponse::class, OAuthConsentViewResponse::class);

        // Согласие спрашиваем всегда, даже если у клиента уже есть действующий токен.
        $this->app->bind(PassportAuthorizationController::class, AuthorizationController::class);

        // Регистрация клиентов: http-callback только на localhost.
        $this->app->bind(OAuthRegisterController::class, ClientRegistrationController::class);

        // Passport привязывает StatefulGuard контекстно к своему контроллеру, а не к подклассу.
        $this->app->when(AuthorizationController::class)
            ->needs(StatefulGuard::class)
            ->give(static function (): StatefulGuard {
                /** @var string|null $guardName */
                $guardName = config('passport.guard');

                return Auth::guard($guardName);
            });
    }

    public function boot(): void
    {
        Passport::tokensExpireIn(CarbonInterval::hours(self::ACCESS_TOKEN_TTL_HOURS));
        Passport::refreshTokensExpireIn(CarbonInterval::days(self::REFRESH_TOKEN_TTL_DAYS));

        Passport::tokensCan([
            Registrar::OAUTH_SCOPE => 'Работа с вашими данными EasyList через MCP: вакансии, справочники, задачи, статистика и списки покупок',
        ]);

        // Клиент, не указавший scope, получает mcp:use: экран согласия показывает его,
        // а /mcp принимает только токены с этой областью.
        Passport::defaultScopes([Registrar::OAUTH_SCOPE]);

        RateLimiter::for('oauth', fn (Request $request): Limit => Limit::perMinute(self::OAUTH_REQUESTS_PER_MINUTE)
            ->by((string) $request->ip()));

        RateLimiter::for('mcp', function (Request $request): Limit {
            $userId = $request->user('api')?->getAuthIdentifier();

            return Limit::perMinute(self::MCP_REQUESTS_PER_MINUTE)
                ->by(is_scalar($userId) ? 'user:' . $userId : 'ip:' . $request->ip());
        });
    }
}
