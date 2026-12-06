<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Contracts\AiCompanyAnalyzerContract;
use App\Contracts\AiFormatterContract;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProviderSelectionTest extends TestCase
{
    public function test_claude_still_routes_formatting_to_the_skill_server(): void
    {
        $endpoint = 'https://claude.example.test/api/claude/json';
        Http::preventStrayRequests();
        Http::fake([$endpoint => Http::response(['result' => ['data' => '# Текст']])]);
        config()->set(['ai.provider' => 'claude', 'ai.claude.url' => $endpoint]);
        $this->app->register(AppServiceProvider::class, true);

        $this->assertSame('# Текст', $this->app->make(AiFormatterContract::class)->format('Текст'));
        Http::assertSent(fn (Request $request): bool => str_contains($request->body(), '/format Текст'));
    }

    public function test_polza_keeps_its_per_task_model_and_search_plugin(): void
    {
        $endpoint = 'https://polza.example.test/v1/chat/completions';
        Http::preventStrayRequests();
        Http::fake([$endpoint => Http::response(['choices' => [['message' => ['content' => '{"overview":"Компания"}']]]])]);
        config()->set([
            'ai.provider' => 'polza',
            'ai.polza.base_url' => 'https://polza.example.test/v1',
            'ai.polza.api_key' => 'polza-test-key',
            'ai.polza.tasks.company.model' => 'research-model',
        ]);
        $this->app->register(AppServiceProvider::class, true);

        $this->assertSame(['overview' => 'Компания'], $this->app->make(AiCompanyAnalyzerContract::class)->analyze('SAP', null));
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer polza-test-key')
            && $request['model'] === 'research-model' && $request['plugins'] === [['id' => 'web']]
            && $request['temperature'] === 0.2 && ! isset($request['reasoning']));
    }
}
