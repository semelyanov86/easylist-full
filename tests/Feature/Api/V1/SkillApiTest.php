<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Job;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SkillApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function blankTitleProvider(): array
    {
        return [
            'missing' => [[]],
            'empty' => [['title' => '']],
            'only spaces' => [['title' => '   ']],
        ];
    }

    public function test_index_returns_401_without_token(): void
    {
        $this->getJson('/api/v1/skills')->assertUnauthorized();
    }

    public function test_store_returns_401_without_token(): void
    {
        $this->postJson('/api/v1/skills', ['title' => 'PHP'])->assertUnauthorized();
        $this->assertDatabaseCount('skills', 0);
    }

    public function test_index_returns_whole_directory_sorted_by_title_without_limit(): void
    {
        Sanctum::actingAs($this->user);

        foreach (range(1, 25) as $number) {
            Skill::factory()->for($this->user)->create(['title' => sprintf('Skill %02d', 26 - $number)]);
        }

        $response = $this->getJson('/api/v1/skills');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('data.0.type', 'skills')
            ->assertJsonPath('data.0.attributes.title', 'Skill 01')
            ->assertJsonPath('data.24.attributes.title', 'Skill 25');
    }

    public function test_index_sorts_by_title_descending(): void
    {
        Sanctum::actingAs($this->user);

        Skill::factory()->for($this->user)->create(['title' => 'Docker']);
        Skill::factory()->for($this->user)->create(['title' => 'PHP']);
        Skill::factory()->for($this->user)->create(['title' => 'Laravel']);

        $response = $this->getJson('/api/v1/skills?sort=-title');

        $response->assertOk();
        $this->assertSame(['PHP', 'Laravel', 'Docker'], $response->json('data.*.attributes.title'));
    }

    public function test_index_counts_only_not_deleted_jobs_of_skill(): void
    {
        Sanctum::actingAs($this->user);

        $php = Skill::factory()->for($this->user)->create(['title' => 'PHP']);
        Skill::factory()->for($this->user)->create(['title' => 'Unused']);

        $jobs = Job::factory()->count(3)->for($this->user)->create();
        $php->jobs()->attach($jobs->pluck('id'));
        $jobs->first()?->delete();

        $response = $this->getJson('/api/v1/skills');

        $response->assertOk()
            ->assertJsonPath('data.0.id', (string) $php->id)
            ->assertJsonPath('data.0.attributes', ['title' => 'PHP', 'jobs_count' => 2])
            ->assertJsonPath('data.1.attributes', ['title' => 'Unused', 'jobs_count' => 0]);
    }

    public function test_index_filters_by_part_of_title_ignoring_case(): void
    {
        Sanctum::actingAs($this->user);

        Skill::factory()->for($this->user)->create(['title' => 'Laravel']);
        Skill::factory()->for($this->user)->create(['title' => 'Английский язык']);
        Skill::factory()->for($this->user)->create(['title' => 'Docker']);

        $this->getJson('/api/v1/skills?filter[search]=RAV')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.title', 'Laravel');

        $this->getJson('/api/v1/skills?filter[search]=АНГЛ')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.title', 'Английский язык');
    }

    public function test_index_search_treats_like_wildcards_literally(): void
    {
        Sanctum::actingAs($this->user);

        Skill::factory()->for($this->user)->create(['title' => '100% remote']);
        Skill::factory()->for($this->user)->create(['title' => 'node_js']);
        Skill::factory()->for($this->user)->create(['title' => 'Docker']);

        $this->getJson('/api/v1/skills?filter[search]=%25')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.title', '100% remote');

        $this->getJson('/api/v1/skills?filter[search]=_')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.title', 'node_js');
    }

    public function test_index_does_not_return_other_users_skills(): void
    {
        Sanctum::actingAs($this->user);

        Skill::factory()->for($this->user)->create(['title' => 'Mine']);
        Skill::factory()->for(User::factory())->create(['title' => 'Foreign']);

        $this->getJson('/api/v1/skills')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.attributes.title', 'Mine');
    }

    public function test_index_rejects_unknown_sort_with_422(): void
    {
        Sanctum::actingAs($this->user);

        $this->getJson('/api/v1/skills?sort=jobs_count')
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.status', '422')
            ->assertJsonPath('errors.0.source.parameter', 'sort')
            ->assertJsonPath('errors.0.detail', 'Допустимые значения sort: title, -title.');
    }

    public function test_store_creates_trimmed_skill_and_returns_201(): void
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/skills', ['title' => '  Laravel  ']);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'skills')
            ->assertJsonPath('data.attributes', ['title' => 'Laravel', 'jobs_count' => 0]);

        $this->assertDatabaseHas('skills', [
            'id' => $response->json('data.id'),
            'user_id' => $this->user->id,
            'title' => 'Laravel',
            'title_normalized' => 'laravel',
        ]);
    }

    public function test_store_returns_existing_skill_with_200_ignoring_case_and_whitespace(): void
    {
        Sanctum::actingAs($this->user);

        $existing = Skill::factory()->for($this->user)->create(['title' => 'Английский']);
        $existing->jobs()->attach(Job::factory()->for($this->user)->create());

        $response = $this->postJson('/api/v1/skills', ['title' => ' АНГЛИЙСКИЙ ']);

        $response->assertOk()
            ->assertJsonPath('data.id', (string) $existing->id)
            ->assertJsonPath('data.attributes', ['title' => 'Английский', 'jobs_count' => 1]);
        $this->assertDatabaseCount('skills', 1);
    }

    public function test_store_creates_own_skill_when_other_user_has_same_title(): void
    {
        Sanctum::actingAs($this->user);

        $foreign = Skill::factory()->for(User::factory())->create(['title' => 'Laravel']);

        $response = $this->postJson('/api/v1/skills', ['title' => 'Laravel']);

        $response->assertCreated();
        $this->assertNotSame((string) $foreign->id, $response->json('data.id'));
        $this->assertDatabaseHas('skills', ['user_id' => $this->user->id, 'title' => 'Laravel']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('blankTitleProvider')]
    public function test_store_rejects_blank_title_with_422(array $payload): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/skills', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/title');

        $this->assertDatabaseCount('skills', 0);
    }

    public function test_store_rejects_title_longer_than_50_characters_with_422(): void
    {
        Sanctum::actingAs($this->user);

        $this->postJson('/api/v1/skills', ['title' => str_repeat('я', 51)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/title');

        $this->assertDatabaseCount('skills', 0);
    }
}
