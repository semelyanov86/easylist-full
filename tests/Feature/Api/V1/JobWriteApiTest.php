<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobStatus;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Создание и редактирование вакансии через API, включая навыки по id и по названиям.
 */
class JobWriteApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private JobStatus $status;

    private JobCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->status = JobStatus::factory()->for($this->user)->create();
        $this->category = JobCategory::factory()->for($this->user)->create();

        Sanctum::actingAs($this->user);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function foreignReferenceProvider(): array
    {
        return [
            'status' => ['job_status_id', 'Статус не найден среди статусов пользователя.'],
            'category' => ['job_category_id', 'Категория не найдена среди категорий пользователя.'],
            'skill' => ['skill_ids', 'Навык не найден среди навыков пользователя.'],
        ];
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function clearSkillsProvider(): array
    {
        return [
            'empty skill_ids' => [['skill_ids' => []]],
            'empty skills' => [['skills' => []]],
            'null skill_ids' => [['skill_ids' => null]],
        ];
    }

    public function test_store_with_all_fields_and_skill_ids_returns_201(): void
    {
        [$php, $laravel] = $this->createSkills(['PHP', 'Laravel']);

        $response = $this->postJson('/api/v1/jobs', [
            ...$this->corePayload(),
            'description' => 'Разработка backend на Laravel',
            'job_url' => 'https://example.com/jobs/123',
            'resume_version_url' => 'https://example.com/resume/v2',
            'salary' => 85000,
            'location_city' => 'Berlin',
            'is_favorite' => true,
            'skill_ids' => [$php->id, $laravel->id],
        ]);

        $response->assertCreated()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('data.type', 'jobs')
            ->assertJsonPath('data.attributes.title', 'Senior PHP Developer')
            ->assertJsonPath('data.attributes.resume_version_url', 'https://example.com/resume/v2')
            ->assertJsonPath('data.attributes.is_favorite', true)
            ->assertJsonPath('data.attributes.salary', 85000)
            ->assertJsonPath('data.relationships.status.data.id', (string) $this->status->id)
            ->assertJsonPath('data.relationships.category.data.id', (string) $this->category->id);

        $this->assertEqualsCanonicalizing(
            [(string) $php->id, (string) $laravel->id],
            $response->json('data.relationships.skills.data.*.id'),
        );
        $this->assertEqualsCanonicalizing(
            ['job-statuses', 'job-categories', 'skills', 'skills'],
            $response->json('included.*.type'),
        );

        $job = $this->createdJob($response);
        $this->assertSame($this->user->id, $job->user_id);
        $this->assertSame('Example GmbH', $job->company_name);
        $this->assertSame('Berlin', $job->location_city);
        $this->assertSame('https://example.com/jobs/123', $job->job_url);
        $this->assertSame('Разработка backend на Laravel', $job->description);
        $this->assertTrue($job->is_favorite);
        $this->assertNotNull($job->uuid);
        $this->assertEqualsCanonicalizing([$php->id, $laravel->id], $job->skills()->pluck('skills.id')->all());
    }

    public function test_store_with_skill_titles_reuses_existing_and_creates_missing_skills(): void
    {
        [$php] = $this->createSkills(['PHP']);
        Skill::factory()->for(User::factory())->create(['title' => 'Docker']);

        $response = $this->postJson('/api/v1/jobs', [
            ...$this->corePayload(),
            'skills' => ['php', 'Laravel', ' laravel ', 'Docker'],
        ]);

        $response->assertCreated();

        $ownSkills = Skill::query()->where('user_id', $this->user->id)->orderBy('title')->get();
        $this->assertSame(['Docker', 'Laravel', 'PHP'], $ownSkills->pluck('title')->all());
        $this->assertSame(2, Skill::query()->where('title', 'Docker')->count());

        $job = $this->createdJob($response);
        $this->assertEqualsCanonicalizing($ownSkills->pluck('id')->all(), $job->skills()->pluck('skills.id')->all());
        $this->assertContains((string) $php->id, (array) $response->json('data.relationships.skills.data.*.id'));
        $this->assertEqualsCanonicalizing(['Docker', 'Laravel', 'PHP'], collect((array) $response->json('included'))
            ->where('type', 'skills')->pluck('attributes.title')->all());
    }

    public function test_store_without_skills_creates_job_without_skills(): void
    {
        $response = $this->postJson('/api/v1/jobs', $this->corePayload());

        $response->assertCreated()
            ->assertJsonPath('data.attributes.is_favorite', false)
            ->assertJsonPath('data.relationships.skills.data', []);
    }

    public function test_store_rejects_skills_and_skill_ids_together_with_422(): void
    {
        [$php] = $this->createSkills(['PHP']);

        $this->postJson('/api/v1/jobs', [
            ...$this->corePayload(),
            'skill_ids' => [$php->id],
            'skills' => ['Laravel'],
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/skills')
            ->assertJsonPath('errors.0.detail', 'Передайте навыки либо названиями в skills, либо идентификаторами в skill_ids, но не обоими полями сразу.');

        $this->assertDatabaseCount('job_listings', 0);
        $this->assertDatabaseMissing('skills', ['title' => 'Laravel']);
    }

    public function test_store_requires_core_fields_with_422(): void
    {
        $response = $this->postJson('/api/v1/jobs', []);

        $response->assertUnprocessable();
        $this->assertEqualsCanonicalizing(
            ['/data/attributes/title', '/data/attributes/company_name', '/data/attributes/job_status_id', '/data/attributes/job_category_id'],
            $response->json('errors.*.source.pointer'),
        );
    }

    #[DataProvider('foreignReferenceProvider')]
    public function test_store_rejects_other_users_reference_with_422(string $field, string $message): void
    {
        $foreignUser = User::factory()->create();
        $foreignIds = [
            'job_status_id' => JobStatus::factory()->for($foreignUser)->create()->id,
            'job_category_id' => JobCategory::factory()->for($foreignUser)->create()->id,
            'skill_ids' => [Skill::factory()->for($foreignUser)->create()->id],
        ];

        $response = $this->postJson('/api/v1/jobs', [...$this->corePayload(), $field => $foreignIds[$field]]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.0.detail', $message);
        $this->assertDatabaseCount('job_listings', 0);
    }

    public function test_store_rejects_blank_skill_title_with_422(): void
    {
        $this->postJson('/api/v1/jobs', [...$this->corePayload(), 'skills' => ['PHP', '   ']])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/skills.1');

        $this->assertDatabaseCount('job_listings', 0);
        $this->assertDatabaseCount('skills', 0);
    }

    public function test_store_rolls_back_job_and_new_skills_when_skill_creation_fails(): void
    {
        $this->createSkills(['PHP']);
        Skill::creating(static function (Skill $skill): void {
            if ($skill->title === 'Redis') {
                throw new RuntimeException('Сбой при создании навыка');
            }
        });

        $this->postJson('/api/v1/jobs', [...$this->corePayload(), 'skills' => ['Kafka', 'PHP', 'Redis']])
            ->assertServerError();

        $this->assertDatabaseCount('job_listings', 0);
        $this->assertDatabaseCount('job_skill', 0);
        $this->assertDatabaseMissing('skills', ['title' => 'Kafka']);
        $this->assertDatabaseHas('skills', ['title' => 'PHP']);
    }

    public function test_patch_updates_only_given_fields_and_keeps_skills(): void
    {
        [$php] = $this->createSkills(['PHP']);
        $job = $this->createJob(['title' => 'Old title', 'salary' => 50000, 'location_city' => 'Berlin', 'description' => 'Текст'], [$php]);

        $response = $this->patchJson("/api/v1/jobs/{$job->id}", ['salary' => 95000]);

        $response->assertOk()
            ->assertJsonPath('data.attributes.salary', 95000)
            ->assertJsonPath('data.attributes.title', 'Old title')
            ->assertJsonPath('data.relationships.skills.data', [['type' => 'skills', 'id' => (string) $php->id]]);

        $job->refresh();
        $this->assertSame(95000, $job->salary);
        $this->assertSame('Old title', $job->title);
        $this->assertSame('Berlin', $job->location_city);
        $this->assertSame('Текст', $job->description);
        $this->assertSame([$php->id], $job->skills()->pluck('skills.id')->all());
    }

    public function test_patch_with_skill_titles_replaces_skills(): void
    {
        [$php, $go] = $this->createSkills(['PHP', 'Go']);
        $job = $this->createJob([], [$go]);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['salary' => 95000, 'skills' => ['PHP', 'Laravel', 'Redis']])
            ->assertOk();

        $this->assertEqualsCanonicalizing(
            ['PHP', 'Laravel', 'Redis'],
            $job->skills()->pluck('skills.title')->all(),
        );
        $this->assertContains($php->id, $job->skills()->pluck('skills.id')->all());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('clearSkillsProvider')]
    public function test_patch_with_empty_skills_clears_skills(array $payload): void
    {
        $job = $this->createJob([], $this->createSkills(['PHP', 'Laravel']));

        $this->patchJson("/api/v1/jobs/{$job->id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.relationships.skills.data', []);

        $this->assertDatabaseCount('job_skill', 0);
        $this->assertDatabaseCount('skills', 2);
    }

    public function test_patch_toggles_favorite_and_moves_to_own_status(): void
    {
        $offer = JobStatus::factory()->for($this->user)->create();
        $job = $this->createJob(['is_favorite' => false]);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['is_favorite' => true, 'job_status_id' => $offer->id])
            ->assertOk()
            ->assertJsonPath('data.attributes.is_favorite', true)
            ->assertJsonPath('data.relationships.status.data.id', (string) $offer->id);
    }

    public function test_patch_rejects_empty_title_with_422(): void
    {
        $job = $this->createJob(['title' => 'Keep me']);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/title');

        $this->assertSame('Keep me', $job->refresh()->title);
    }

    public function test_patch_rejects_skills_and_skill_ids_together_with_422(): void
    {
        [$php] = $this->createSkills(['PHP']);
        $job = $this->createJob([], [$php]);

        $this->patchJson("/api/v1/jobs/{$job->id}", ['skill_ids' => [], 'skills' => ['Go']])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/skills');

        $this->assertSame([$php->id], $job->skills()->pluck('skills.id')->all());
    }

    public function test_put_requires_core_fields_with_422(): void
    {
        $job = $this->createJob();

        $response = $this->putJson("/api/v1/jobs/{$job->id}", ['salary' => 1000]);

        $response->assertUnprocessable();
        $this->assertEqualsCanonicalizing(
            ['/data/attributes/title', '/data/attributes/company_name', '/data/attributes/job_status_id', '/data/attributes/job_category_id'],
            $response->json('errors.*.source.pointer'),
        );
    }

    public function test_put_without_skill_fields_keeps_skills(): void
    {
        $skills = $this->createSkills(['PHP', 'Laravel']);
        $job = $this->createJob([], $skills);

        $this->putJson("/api/v1/jobs/{$job->id}", [...$this->corePayload(), 'title' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('data.attributes.title', 'Updated');

        $this->assertCount(2, $job->skills()->get());
    }

    public function test_update_of_other_users_job_returns_403(): void
    {
        $foreignJob = Job::factory()->for(User::factory())->create(['title' => 'Foreign']);

        $this->patchJson("/api/v1/jobs/{$foreignJob->id}", ['title' => 'Hacked'])->assertForbidden();

        $this->assertSame('Foreign', $foreignJob->refresh()->title);
    }

    public function test_patch_returns_401_without_token(): void
    {
        $job = $this->createJob(['title' => 'Unchanged']);
        $this->app['auth']->forgetGuards();

        $this->withToken('invalid')->patchJson("/api/v1/jobs/{$job->id}", ['title' => 'Changed'])->assertUnauthorized();

        $this->assertSame('Unchanged', $job->refresh()->title);
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function createdJob(TestResponse $response): Job
    {
        $id = $response->json('data.id');
        $this->assertIsString($id);

        return Job::query()->findOrFail((int) $id);
    }

    /**
     * @return array{title: string, company_name: string, job_status_id: int, job_category_id: int}
     */
    private function corePayload(): array
    {
        return [
            'title' => 'Senior PHP Developer',
            'company_name' => 'Example GmbH',
            'job_status_id' => $this->status->id,
            'job_category_id' => $this->category->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<Skill>  $skills
     */
    private function createJob(array $attributes = [], array $skills = []): Job
    {
        $job = Job::factory()
            ->for($this->user)
            ->for($this->status, 'status')
            ->for($this->category, 'category')
            ->create($attributes);

        $job->skills()->attach(array_map(static fn (Skill $skill): int => $skill->id, $skills));

        return $job;
    }

    /**
     * @param  list<string>  $titles
     * @return list<Skill>
     */
    private function createSkills(array $titles): array
    {
        return array_map(
            fn (string $title): Skill => Skill::factory()->for($this->user)->create(['title' => $title]),
            $titles,
        );
    }
}
