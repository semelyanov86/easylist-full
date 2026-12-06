<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Contracts\AiCompanyAnalyzerContract;
use App\Contracts\AiContactFinderContract;
use App\Contracts\AiCoverLetterContract;
use App\Contracts\AiFormatterContract;
use App\Contracts\AiTagExtractorContract;
use App\Exceptions\AiFormatterException;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OpenAiProviderTest extends TestCase
{
    private const string ENDPOINT = 'https://api.openai.com/v1/responses';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config()->set([
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'test-key',
            'ai.openai.model' => 'test-sol',
            'ai.openai.reasoning_effort' => 'high',
            'ai.openai.research_reasoning_effort' => 'xhigh',
        ]);
        $this->app->register(AppServiceProvider::class, true);
    }

    /** @return array<string, array{string, string, string}> */
    public static function unusableResponses(): array
    {
        return [
            'частичный ответ' => ['incomplete', 'output_text', 'Начало'],
            'отказ модели' => ['completed', 'refusal', 'Отказ'],
            'пустой текст' => ['completed', 'output_text', ' '],
        ];
    }

    public function test_formats_only_the_final_message(): void
    {
        Http::fake([self::ENDPOINT => Http::response([
            'status' => 'completed',
            'output' => [
                ['type' => 'reasoning', 'summary' => []],
                ['type' => 'message', 'role' => 'assistant', 'phase' => 'commentary',
                    'content' => [['type' => 'output_text', 'text' => 'Промежуточный текст']]],
                ['type' => 'message', 'role' => 'assistant', 'phase' => 'final_answer', 'content' => [
                    ['type' => 'output_text', 'text' => '## '],
                    ['type' => 'output_text', 'text' => 'Вакансия'],
                ]],
            ],
        ])]);

        $this->assertSame('## Вакансия', $this->app->make(AiFormatterContract::class)->format('Вакансия'));

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'test-sol' && $request['input'] === 'Вакансия'
            && is_string($request['instructions']) && str_contains($request['instructions'], 'Markdown')
            && $request['reasoning'] === ['effort' => 'high'] && $request['store'] === false
            && ! isset($request['tools']) && ! isset($request['tool_choice']) && ! isset($request['temperature']));
    }

    public function test_extracts_tags_from_vacancy_context_without_search(): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->completion('{"tags":["Laravel"]}'))]);

        $tags = $this->app->make(AiTagExtractorContract::class)->extract([
            'title' => 'Backend Developer', 'company_name' => 'Acme',
            'description' => 'Опыт Laravel', 'existing_tags' => ['PHP'],
        ]);

        $this->assertSame(['Laravel'], $tags);
        Http::assertSent(fn (Request $request): bool => $request['input'] === "Title: Backend Developer\nCompany: Acme\nDescription: Опыт Laravel\nExisting tags: PHP"
            && ! isset($request['tools']));
    }

    public function test_research_and_contact_lookup_require_web_search(): void
    {
        Http::fake([self::ENDPOINT => Http::sequence()
            ->push($this->completion('{"overview":"Разработка ПО"}', search: true))
            ->push($this->completion('{"contacts":[]}', search: true))]);

        $this->assertSame(['overview' => 'Разработка ПО'], $this->app->make(AiCompanyAnalyzerContract::class)->analyze('SAP', 'Walldorf'));
        $this->assertSame([], $this->app->make(AiContactFinderContract::class)->find('SAP', 'Walldorf'));

        Http::assertSentCount(2);
        foreach (Http::recorded() as [$request]) {
            $this->assertSame('Компания: SAP, Walldorf', $request['input']);
            $this->assertSame(['effort' => 'xhigh'], $request['reasoning']);
            $this->assertSame([['type' => 'web_search']], $request['tools']);
            $this->assertSame('required', $request['tool_choice']);
        }
    }

    public function test_rejects_research_without_completed_search(): void
    {
        Http::fake([self::ENDPOINT => Http::response($this->completion('{"overview":"Без поиска"}'))]);
        $this->expectException(AiFormatterException::class);
        $this->expectExceptionMessageIsOrContains('не выполнил веб-поиск');

        $this->app->make(AiCompanyAnalyzerContract::class)->analyze('SAP', null);
    }

    public function test_generates_cover_letter_with_local_template(): void
    {
        $tex = '\documentclass{article}';
        Http::fake([self::ENDPOINT => Http::response($this->completion($tex))]);

        $this->assertSame($tex, $this->app->make(AiCoverLetterContract::class)->generate('/cover-letter-generator Текст'));

        Http::assertSent(fn (Request $request): bool => $request['input'] === 'Текст'
            && is_string($request['instructions']) && str_contains($request['instructions'], '\documentclass')
            && ! isset($request['tools']));
    }

    public function test_missing_key_fails_before_network_request(): void
    {
        config()->set('ai.openai.api_key', '');
        $this->expectException(AiFormatterException::class);
        $this->expectExceptionMessageIsOrContains('OPENAI_API_KEY');

        $this->app->make(AiFormatterContract::class)->format('Текст');
    }

    public function test_http_error_reports_status_and_code_without_echoing_credentials(): void
    {
        Http::fake([self::ENDPOINT => Http::response([
            'error' => ['code' => 'invalid_api_key', 'message' => 'Incorrect API key provided: secret'],
        ], 401)]);

        $this->expectException(AiFormatterException::class);
        $this->expectExceptionMessageMatches('/OpenAI HTTP 401 \(invalid_api_key\)$/');

        $this->app->make(AiFormatterContract::class)->format('Текст');
    }

    public function test_connection_failure_is_reported_as_ai_error(): void
    {
        Http::fake([self::ENDPOINT => Http::failedConnection()]);
        $this->expectException(AiFormatterException::class);
        $this->expectExceptionMessageIsOrContains('соединиться с OpenAI');

        $this->app->make(AiFormatterContract::class)->format('Текст');
    }

    #[DataProvider('unusableResponses')]
    public function test_rejects_unusable_output(string $status, string $partType, string $text): void
    {
        Http::fake([self::ENDPOINT => Http::response(['status' => $status, 'output' => [[
            'type' => 'message', 'role' => 'assistant', 'content' => [['type' => $partType, 'text' => $text]],
        ]]])]);
        $this->expectException(AiFormatterException::class);

        $this->app->make(AiFormatterContract::class)->format('Текст');
    }

    /** @return array{status: string, output: list<array<string, array<int, array<string, string>>|string>>} */
    private function completion(string $text, bool $search = false): array
    {
        $output = $search ? [['type' => 'web_search_call', 'status' => 'completed']] : [];
        $output[] = ['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => $text]]];

        return ['status' => 'completed', 'output' => $output];
    }
}
