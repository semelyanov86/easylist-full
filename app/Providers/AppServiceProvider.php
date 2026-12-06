<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\AiCompanyAnalyzerContract;
use App\Contracts\AiContactFinderContract;
use App\Contracts\AiCoverLetterContract;
use App\Contracts\AiFormatterContract;
use App\Contracts\AiPromptClientContract;
use App\Contracts\AiTagExtractorContract;
use App\Contracts\TickTickClientContract;
use App\Models\User;
use App\Services\AiClientService;
use App\Services\AiCompanyAnalyzerService;
use App\Services\AiContactFinderService;
use App\Services\AiCoverLetterService;
use App\Services\AiFormatterService;
use App\Services\AiTagExtractorService;
use App\Services\Ai\PromptCompanyAnalyzerService;
use App\Services\Ai\PromptContactFinderService;
use App\Services\Ai\PromptCoverLetterService;
use App\Services\Ai\PromptFormatterService;
use App\Services\Ai\PromptRepository;
use App\Services\Ai\PromptTagExtractorService;
use App\Services\OpenAi\OpenAiResponsesClient;
use App\Services\Polza\PolzaChatClient;
use App\Services\TickTickClientService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Pulse\Facades\Pulse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[\Override]
    public function register(): void
    {
        $this->registerAiTransports();
        $this->registerAiProvider();
        $this->registerTickTick();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Pulse::user(fn (User $user) => [
            'name' => $user->name,
            'extra' => $user->email,
        ]);
        Gate::define('viewPulse', fn (User $user) => $user->email === 'se@sergeyem.ru');
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }

    /**
     * Зарегистрировать общие транспорты ИИ-провайдеров.
     */
    private function registerAiTransports(): void
    {
        $this->app->singleton(function (): AiClientService {
            /** @var string $url */
            $url = config('ai.claude.url');

            /** @var string $token */
            $token = config('ai.claude.token');

            /** @var int $timeout */
            $timeout = config('ai.claude.timeout');

            return new AiClientService(url: $url, token: $token, timeout: $timeout);
        });

        $this->app->singleton(function (): PolzaChatClient {
            /** @var string $apiKey */
            $apiKey = config('ai.polza.api_key');

            /** @var string $baseUrl */
            $baseUrl = config('ai.polza.base_url');

            /** @var int $timeout */
            $timeout = config('ai.polza.timeout');

            return new PolzaChatClient(apiKey: $apiKey, baseUrl: $baseUrl, timeout: $timeout);
        });

        $this->app->singleton(PromptRepository::class, fn (): PromptRepository => new PromptRepository());
    }

    /**
     * Привязать реализации ИИ-контрактов к выбранному провайдеру.
     */
    private function registerAiProvider(): void
    {
        /** @var string $provider */
        $provider = config('ai.provider', 'polza');

        if ($provider !== 'openai' && $provider !== 'polza') {
            $this->bindClaudeProvider();

            return;
        }

        $this->app->singleton(AiPromptClientContract::class, $provider === 'openai' ? OpenAiResponsesClient::class : PolzaChatClient::class);
        $this->app->singleton(AiFormatterContract::class, PromptFormatterService::class);
        $this->app->singleton(AiTagExtractorContract::class, PromptTagExtractorService::class);
        $this->app->singleton(AiCompanyAnalyzerContract::class, PromptCompanyAnalyzerService::class);
        $this->app->singleton(AiContactFinderContract::class, PromptContactFinderService::class);
        $this->app->singleton(AiCoverLetterContract::class, PromptCoverLetterService::class);
    }

    /**
     * Привязки прежнего провайдера (skill-сервер ask.sergeyem.ru).
     */
    private function bindClaudeProvider(): void
    {
        $this->app->singleton(AiFormatterContract::class, fn (): AiFormatterContract => new AiFormatterService(
            client: $this->app->make(AiClientService::class),
        ));

        $this->app->singleton(AiTagExtractorContract::class, fn (): AiTagExtractorContract => new AiTagExtractorService(
            client: $this->app->make(AiClientService::class),
        ));

        $this->app->singleton(AiCompanyAnalyzerContract::class, fn (): AiCompanyAnalyzerContract => new AiCompanyAnalyzerService(
            client: $this->app->make(AiClientService::class),
        ));

        $this->app->singleton(AiContactFinderContract::class, fn (): AiContactFinderContract => new AiContactFinderService(
            client: $this->app->make(AiClientService::class),
        ));

        $this->app->singleton(function (): AiCoverLetterContract {
            /** @var string $url */
            $url = config('ai.claude.url');

            /** @var string $token */
            $token = config('ai.claude.token');

            /** @var int $timeout */
            $timeout = config('ai.claude.timeout');

            /** @var string $baseUrl */
            $baseUrl = config('ai.claude.base_url');

            return new AiCoverLetterService(url: $url, token: $token, timeout: $timeout, baseUrl: $baseUrl);
        });
    }

    /**
     * Регистрация клиента TickTick.
     */
    private function registerTickTick(): void
    {
        $this->app->singleton(function (): TickTickClientContract {
            /** @var string $baseUrl */
            $baseUrl = config('services.ticktick.base_url');

            /** @var int $timeout */
            $timeout = config('services.ticktick.timeout');

            return new TickTickClientService(
                baseUrl: $baseUrl,
                timeout: $timeout,
            );
        });
    }
}
