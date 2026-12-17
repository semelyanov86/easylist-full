<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JobStatusApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_returns_401_without_token(): void
    {
        $this->getJson('/api/v1/job-statuses')->assertUnauthorized();
    }

    public function test_returns_all_statuses_in_user_order_with_job_counts(): void
    {
        Sanctum::actingAs($this->user);

        $applied = JobStatus::factory()->for($this->user)->create(['title' => 'Отклик', 'color' => 'blue']);
        $interview = JobStatus::factory()->for($this->user)->create(['title' => 'Интервью', 'color' => 'green']);
        $empty = JobStatus::factory()->for($this->user)->create(['title' => 'Оффер']);
        $applied->update(['order_column' => 3]);
        $interview->update(['order_column' => 1]);
        $empty->update(['order_column' => 2]);
        JobStatus::factory()->for(User::factory())->create(['title' => 'Чужой']);

        Job::factory()->count(2)->for($this->user)->for($applied, 'status')->create();
        Job::factory()->for($this->user)->for($interview, 'status')->create();
        Job::factory()->for($this->user)->for($interview, 'status')->create()->delete();

        $response = $this->getJson('/api/v1/job-statuses');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.type', 'job-statuses')
            ->assertJsonPath('data.0.id', (string) $interview->id)
            ->assertJsonPath('data.0.attributes', [
                'title' => 'Интервью',
                'description' => $interview->description,
                'color' => 'green',
                'order_column' => 1,
                'jobs_count' => 1,
            ]);
        $this->assertSame(['Интервью', 'Оффер', 'Отклик'], $response->json('data.*.attributes.title'));
        $this->assertSame([1, 0, 2], $response->json('data.*.attributes.jobs_count'));
    }

    public function test_category_filter_limits_counts_and_keeps_all_statuses(): void
    {
        Sanctum::actingAs($this->user);

        $first = JobStatus::factory()->for($this->user)->create();
        $second = JobStatus::factory()->for($this->user)->create();
        $category = JobCategory::factory()->for($this->user)->create();
        $otherCategory = JobCategory::factory()->for($this->user)->create();

        Job::factory()->for($this->user)->for($first, 'status')->for($category, 'category')->create();
        Job::factory()->count(2)->for($this->user)->for($second, 'status')->for($otherCategory, 'category')->create();

        $response = $this->getJson("/api/v1/job-statuses?filter[job_category_id]={$category->id}");

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame([1, 0], $response->json('data.*.attributes.jobs_count'));
    }

    public function test_rejects_non_integer_category_filter_with_422(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/job-statuses?filter[job_category_id]=abc')
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.parameter', 'filter[job_category_id]');
    }
}
