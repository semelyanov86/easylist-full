<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Contracts\AiFormatterContract;
use App\Contracts\AiTagExtractorContract;
use App\Models\Job;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('e2e-openai')]
class OpenAiE2ETest extends TestCase
{
    use LazilyRefreshDatabase;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('OPENAI_E2E_LIVE') !== '1') {
            $this->markTestSkipped('Для платной проверки запустите task test:e2e:openai.');
        }

        $this->assertSame('openai', config('ai.provider'));
    }

    public function test_formats_job_description(): void
    {
        $text = $this->app->make(AiFormatterContract::class)
            ->format("Вакансия\nPHP-разработчик\nТребования\nLaravel\nPostgreSQL");

        $this->assertStringContainsString('Laravel', $text);
        $this->assertMatchesRegularExpression('/^(?:#+ |[-*] |\*\*)/m', $text);
    }

    public function test_extracts_existing_skill(): void
    {
        $tags = $this->app->make(AiTagExtractorContract::class)->extract([
            'title' => 'PHP-разработчик',
            'company_name' => 'Пример',
            'description' => 'Разработка на Laravel.',
            'existing_tags' => ['Laravel'],
        ]);

        $this->assertContains('Laravel', $tags);
    }

    public function test_researches_public_company(): void
    {
        config()->set('queue.default', 'database');
        $user = User::factory()->premium()->create();
        $job = Job::factory()->for($user)->create(['company_name' => 'SAP SE', 'location_city' => 'Walldorf']);

        $this->actingAs($user)->post(route('ai.company-analysis', $job))->assertRedirect();
        Artisan::call('queue:work', ['--once' => true]);

        $this->get(route('jobs.show', $job))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('job.company_research_status', 'completed')
            ->where('job.company_info.info.overview', fn (string $text): bool => trim($text) !== '')
            ->where('job.company_info.info.links.website', fn (string $url): bool => preg_match('~^https?://(?:[a-z0-9-]+\.)*sap\.com(?:/|$)~i', $url) === 1));
    }
}
