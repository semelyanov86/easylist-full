<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Contracts\AiCompanyAnalyzerContract;
use App\Contracts\AiContactFinderContract;
use App\Jobs\AnalyzeCompanyJob;
use App\Jobs\FindContactsJob;
use App\Models\Job;
use App\Models\User;
use App\Services\FakeAiCompanyAnalyzerService;
use App\Services\FakeAiContactFinderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ResearchBatchesTest extends TestCase
{
    use RefreshDatabase;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        config()->set(['ai.provider' => 'openai', 'ai.openai.timeout' => 130, 'queue.default' => 'database']);
    }

    public function test_duplicate_clicks_queue_one_company_research_and_show_the_saved_result(): void
    {
        $user = User::factory()->premium()->create();
        $job = Job::factory()->for($user)->create();
        $analyzer = new FakeAiCompanyAnalyzerService();
        $analyzer->withResponse(['overview' => 'О компании']);
        $this->app->instance(AiCompanyAnalyzerContract::class, $analyzer);

        $this->actingAs($user)->post(route('ai.company-analysis', $job))->assertRedirect();
        $this->post(route('ai.company-analysis', $job))->assertRedirect();
        $this->assertDatabaseCount(config()->string('queue.connections.database.table'), 1);
        $this->get(route('jobs.show', $job))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('job.company_research_status', 'pending')->where('job.company_info', null));

        Artisan::call('queue:work', ['--once' => true]);

        $this->get(route('jobs.show', $job))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('job.company_research_status', 'completed')->where('job.company_info.info.overview', 'О компании'));
    }

    public function test_failed_search_is_visible_and_can_be_retried(): void
    {
        $user = User::factory()->premium()->create();
        $job = Job::factory()->for($user)->create();
        $finder = new FakeAiContactFinderService();
        $finder->shouldFail();
        $this->app->instance(AiContactFinderContract::class, $finder);

        $this->actingAs($user)->post(route('ai.find-contacts', $job))->assertRedirect();
        Artisan::call('queue:work', ['--once' => true]);
        $this->get(route('jobs.show', $job))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('job.contact_research_status', 'failed'));

        $this->post(route('ai.find-contacts', $job))->assertRedirect();
        $this->get(route('jobs.show', $job))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('job.contact_research_status', 'pending'));
    }

    public function test_research_jobs_allow_time_for_the_http_call_and_only_one_attempt(): void
    {
        Queue::fake();
        $user = User::factory()->premium()->create();
        $job = Job::factory()->for($user)->create();

        $this->actingAs($user)->post(route('ai.company-analysis', $job));
        $this->post(route('ai.find-contacts', $job));

        Queue::assertPushed(AnalyzeCompanyJob::class, fn (AnalyzeCompanyJob $work): bool => $work->timeout === 145 && $work->tries === 1);
        Queue::assertPushed(FindContactsJob::class, fn (FindContactsJob $work): bool => $work->timeout === 145 && $work->tries === 1);
    }
}
