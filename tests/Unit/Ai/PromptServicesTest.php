<?php

declare(strict_types=1);

namespace Tests\Unit\Ai;

use App\Exceptions\AiFormatterException;
use App\Services\Ai\PromptCompanyAnalyzerService;
use App\Services\Ai\PromptContactFinderService;
use App\Services\Ai\PromptCoverLetterService;
use App\Services\Ai\PromptFormatterService;
use App\Services\Ai\PromptRepository;
use App\Services\Ai\PromptTagExtractorService;
use App\Services\FakeAiPromptClient;
use Tests\TestCase;

class PromptServicesTest extends TestCase
{
    private PromptRepository $prompts;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->prompts = new PromptRepository();
    }

    public function test_formatter_returns_trimmed_markdown(): void
    {
        $client = new FakeAiPromptClient("  # Заголовок\n\nТекст  ");

        $service = new PromptFormatterService($client, $this->prompts);

        $this->assertSame("# Заголовок\n\nТекст", $service->format('сырой текст'));
    }

    public function test_tag_extractor_parses_tags(): void
    {
        $client = new FakeAiPromptClient('{"tags": ["PHP", "Laravel", "Vue.js"]}');

        $service = new PromptTagExtractorService($client, $this->prompts);

        $tags = $service->extract([
            'title' => 'Backend Developer',
            'company_name' => 'Acme',
            'description' => 'PHP, Laravel',
            'existing_tags' => ['PHP'],
        ]);

        $this->assertSame(['PHP', 'Laravel', 'Vue.js'], $tags);

    }

    public function test_tag_extractor_throws_on_unparseable_json(): void
    {
        $client = new FakeAiPromptClient('извините, не могу выполнить запрос');

        $service = new PromptTagExtractorService($client, $this->prompts);

        $this->expectException(AiFormatterException::class);

        $service->extract([
            'title' => 't',
            'company_name' => 'c',
            'description' => null,
            'existing_tags' => [],
        ]);
    }

    public function test_tag_extractor_returns_empty_on_missing_tags(): void
    {
        $client = new FakeAiPromptClient('{"other": true}');

        $service = new PromptTagExtractorService($client, $this->prompts);

        $this->assertSame([], $service->extract([
            'title' => 't',
            'company_name' => 'c',
            'description' => null,
            'existing_tags' => [],
        ]));
    }

    public function test_company_analyzer_returns_decoded_object(): void
    {
        $client = new FakeAiPromptClient('{"overview": "Делает софт", "industry": "IT", "tech_stack": ["PHP"]}');

        $service = new PromptCompanyAnalyzerService($client, $this->prompts);

        $result = $service->analyze('Acme', 'Berlin');

        $this->assertSame('Делает софт', $result['overview']);
        $this->assertSame(['PHP'], $result['tech_stack']);
    }

    public function test_contact_finder_parses_wrapped_contacts(): void
    {
        $client = new FakeAiPromptClient('{"contacts": [{"first_name": "Anna", "last_name": "Müller", "position": "Recruiter"}]}');

        $service = new PromptContactFinderService($client, $this->prompts);

        $contacts = $service->find('Acme', 'Berlin');

        $this->assertCount(1, $contacts);
        $this->assertSame('Anna', data_get($contacts, '0.first_name'));
    }

    public function test_contact_finder_parses_bare_array(): void
    {
        $client = new FakeAiPromptClient('[{"first_name": "Bob"}]');

        $service = new PromptContactFinderService($client, $this->prompts);

        $contacts = $service->find('Acme', null);

        $this->assertSame('Bob', data_get($contacts, '0.first_name'));
    }

    public function test_cover_letter_returns_latex_and_strips_command(): void
    {
        $client = new FakeAiPromptClient("```latex\n\\documentclass{article}\\begin{document}Hi\\end{document}\n```");

        $service = new PromptCoverLetterService($client, $this->prompts);

        $tex = $service->generate('/cover-letter-generator Обо мне...');

        $this->assertStringStartsWith('\documentclass', $tex);
        $this->assertStringContainsString('\end{document}', $tex);
        $this->assertStringNotContainsString('```', $tex);
    }

    public function test_cover_letter_throws_when_no_documentclass(): void
    {
        $client = new FakeAiPromptClient('Извините, я не смог сгенерировать письмо.');

        $service = new PromptCoverLetterService($client, $this->prompts);

        $this->expectException(AiFormatterException::class);

        $service->generate('/cover-letter-generator Обо мне...');
    }
}
