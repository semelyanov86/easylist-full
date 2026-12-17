<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\CompanyInfo;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobStatus;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Список вакансий: /jobs и /job-categories/{id}/jobs используют одну реализацию,
 * поэтому общие сценарии проверяются на обоих адресах.
 */
class JobListApiTest extends TestCase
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
     * @return array<string, array{string}>
     */
    public static function endpointProvider(): array
    {
        return [
            'jobs' => ['jobs'],
            'category jobs' => ['category'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function fieldFilterProvider(): array
    {
        return [
            'title on jobs' => ['jobs', 'title'],
            'company_name on jobs' => ['jobs', 'company_name'],
            'location_city on jobs' => ['jobs', 'location_city'],
            'title on category jobs' => ['category', 'title'],
            'company_name on category jobs' => ['category', 'company_name'],
            'location_city on category jobs' => ['category', 'location_city'],
        ];
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function favoriteFilterProvider(): array
    {
        return [
            'true string' => ['true', true],
            'one' => ['1', true],
            'false string' => ['false', false],
            'zero' => ['0', false],
        ];
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function sortProvider(): array
    {
        return [
            'title' => ['title', ['a', 'b', 'c']],
            '-title' => ['-title', ['c', 'b', 'a']],
            'company_name' => ['company_name', ['b', 'c', 'a']],
            '-company_name' => ['-company_name', ['a', 'c', 'b']],
            'location_city (empty last)' => ['location_city', ['c', 'a', 'b']],
            '-location_city (empty last)' => ['-location_city', ['a', 'c', 'b']],
            'salary (empty last)' => ['salary', ['b', 'a', 'c']],
            '-salary (empty last)' => ['-salary', ['a', 'b', 'c']],
            'created_at' => ['created_at', ['c', 'a', 'b']],
            '-created_at' => ['-created_at', ['b', 'a', 'c']],
            'updated_at' => ['updated_at', ['b', 'c', 'a']],
            '-updated_at' => ['-updated_at', ['a', 'c', 'b']],
            'default is -updated_at' => ['', ['a', 'c', 'b']],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidParameterProvider(): array
    {
        return [
            'unknown filter' => ['filter[salary]=100', 'filter'],
            'non-integer status' => ['filter[status_id]=abc', 'filter[status_id]'],
            'invalid favorite flag' => ['filter[is_favorite]=yes', 'filter[is_favorite]'],
            'invalid skills match' => ['filter[skills_match]=most', 'filter[skills_match]'],
            'non-integer skill id' => ['filter[skill_ids][]=abc', 'filter[skill_ids][0]'],
            'invalid date' => ['filter[date_from]=yesterday-ish', 'filter[date_from]'],
            'zero page number' => ['page[number]=0', 'page[number]'],
            'unknown page key' => ['page[offset]=10', 'page'],
        ];
    }

    #[DataProvider('endpointProvider')]
    public function test_returns_401_without_token(string $endpoint): void
    {
        $this->app['auth']->forgetGuards();

        $this->withToken('invalid')->getJson($this->listUrl($endpoint))->assertUnauthorized();
    }

    #[DataProvider('fieldFilterProvider')]
    public function test_field_filter_matches_part_of_that_field_ignoring_case(string $endpoint, string $field): void
    {
        $match = $this->createJob([$field => 'Senior Berlin Siemens']);
        $this->createJob(['title' => 'Other', 'company_name' => 'Other', 'location_city' => 'Other']);
        $this->createJob(['title' => 'Other', 'company_name' => 'Other', 'location_city' => 'Other', ...$this->otherFieldsThan($field, 'Siemens')]);

        $response = $this->getJson($this->listUrl($endpoint, "filter[{$field}]=SIEMENS"));

        $this->assertJobIds($response, [$match->id]);
    }

    #[DataProvider('endpointProvider')]
    public function test_search_matches_title_company_or_city(string $endpoint): void
    {
        $byTitle = $this->createJob(['title' => 'Laravel Developer']);
        $byCompany = $this->createJob(['company_name' => 'laravel GmbH']);
        $byCity = $this->createJob(['location_city' => 'Laravelstadt']);
        $this->createJob(['title' => 'Go Developer', 'company_name' => 'Acme', 'location_city' => 'Berlin', 'description' => 'Laravel']);

        $response = $this->getJson($this->listUrl($endpoint, 'filter[search]=LARAVEL&sort=created_at'));

        $this->assertJobIds($response, [$byTitle->id, $byCompany->id, $byCity->id]);
    }

    public function test_text_filters_treat_like_wildcards_literally(): void
    {
        $percent = $this->createJob(['title' => '100% remote']);
        $underscore = $this->createJob(['title' => 'node_js']);
        $this->createJob(['title' => 'Backend']);

        $this->assertJobIds($this->getJson('/api/v1/jobs?filter[title]=%25'), [$percent->id]);
        $this->assertJobIds($this->getJson('/api/v1/jobs?filter[search]=_'), [$underscore->id]);
    }

    #[DataProvider('endpointProvider')]
    public function test_combines_different_filters_with_and(string $endpoint): void
    {
        $match = $this->createJob(['title' => 'PHP Developer', 'location_city' => 'Berlin', 'is_favorite' => true]);
        $this->createJob(['title' => 'PHP Developer', 'location_city' => 'Munich', 'is_favorite' => true]);
        $this->createJob(['title' => 'Go Developer', 'location_city' => 'Berlin', 'is_favorite' => true]);
        $this->createJob(['title' => 'PHP Developer', 'location_city' => 'Berlin', 'is_favorite' => false]);

        $response = $this->getJson($this->listUrl($endpoint, 'filter[title]=PHP&filter[location_city]=Berlin&filter[is_favorite]=true'));

        $this->assertJobIds($response, [$match->id]);
    }

    public function test_status_and_category_filters_on_jobs_endpoint(): void
    {
        $otherStatus = JobStatus::factory()->for($this->user)->create();
        $otherCategory = JobCategory::factory()->for($this->user)->create();
        $match = $this->createJob(status: $otherStatus, category: $otherCategory);
        $this->createJob(status: $otherStatus);
        $this->createJob(category: $otherCategory);

        $response = $this->getJson("/api/v1/jobs?filter[job_category_id]={$otherCategory->id}&filter[status_id]={$otherStatus->id}");

        $this->assertJobIds($response, [$match->id]);
    }

    #[DataProvider('favoriteFilterProvider')]
    public function test_favorite_filter_accepts_boolean_strings(string $value, bool $expectFavorite): void
    {
        $favorite = $this->createJob(['is_favorite' => true]);
        $regular = $this->createJob(['is_favorite' => false]);

        $response = $this->getJson("/api/v1/jobs?filter[is_favorite]={$value}");

        $this->assertJobIds($response, [$expectFavorite ? $favorite->id : $regular->id]);
    }

    public function test_date_filters_limit_creation_date(): void
    {
        $this->createJob(['created_at' => '2026-01-10 12:00:00']);
        $match = $this->createJob(['created_at' => '2026-02-15 12:00:00']);
        $this->createJob(['created_at' => '2026-03-20 12:00:00']);

        $response = $this->getJson('/api/v1/jobs?filter[date_from]=2026-02-01&filter[date_to]=2026-02-28');

        $this->assertJobIds($response, [$match->id]);
    }

    #[DataProvider('endpointProvider')]
    public function test_skill_filters_match_any_or_all_skills(string $endpoint): void
    {
        [$php, $laravel, $docker] = $this->createSkills(['PHP', 'Laravel', 'Docker']);
        $phpOnly = $this->createJob(['created_at' => now()->subDays(3)], skills: [$php]);
        $both = $this->createJob(['created_at' => now()->subDays(2)], skills: [$php, $laravel]);
        $this->createJob(['created_at' => now()->subDay()], skills: [$docker]);

        $this->assertJobIds(
            $this->getJson($this->listUrl($endpoint, "filter[skill_id]={$laravel->id}")),
            [$both->id],
        );
        $this->assertJobIds(
            $this->getJson($this->listUrl($endpoint, "filter[skill_ids][]={$php->id}&filter[skill_ids][]={$laravel->id}&sort=created_at")),
            [$phpOnly->id, $both->id],
        );
        $this->assertJobIds(
            $this->getJson($this->listUrl($endpoint, "filter[skill_ids][]={$php->id}&filter[skill_ids][]={$laravel->id}&filter[skills_match]=all")),
            [$both->id],
        );
    }

    public function test_skill_id_and_skill_ids_are_combined_with_and(): void
    {
        [$php, $laravel, $docker] = $this->createSkills(['PHP', 'Laravel', 'Docker']);
        $phpWithDocker = $this->createJob(skills: [$php, $docker]);
        $this->createJob(skills: [$php]);
        $this->createJob(skills: [$laravel, $docker]);

        $response = $this->getJson("/api/v1/jobs?filter[skill_id]={$php->id}&filter[skill_ids][]={$laravel->id}&filter[skill_ids][]={$docker->id}");

        $this->assertJobIds($response, [$phpWithDocker->id]);
    }

    public function test_skill_ids_accept_comma_separated_list(): void
    {
        [$php, $laravel] = $this->createSkills(['PHP', 'Laravel']);
        $both = $this->createJob(skills: [$php, $laravel]);
        $this->createJob(skills: [$php]);

        $response = $this->getJson("/api/v1/jobs?filter[skill_ids]={$php->id},{$laravel->id}&filter[skills_match]=all");

        $this->assertJobIds($response, [$both->id]);
    }

    public function test_filters_never_return_other_users_jobs(): void
    {
        $foreignUser = User::factory()->create();
        $foreignSkill = Skill::factory()->for($foreignUser)->create(['title' => 'PHP']);
        $foreignJob = Job::factory()->for($foreignUser)->create(['title' => 'PHP Developer']);
        $foreignJob->skills()->attach($foreignSkill);
        $this->createJob(['title' => 'Go Developer']);

        $this->assertJobIds($this->getJson("/api/v1/jobs?filter[skill_id]={$foreignSkill->id}"), []);
        $this->assertJobIds($this->getJson('/api/v1/jobs?filter[search]=PHP'), []);
        $this->assertJobIds($this->getJson("/api/v1/jobs?filter[job_category_id]={$foreignJob->job_category_id}"), []);
    }

    #[DataProvider('endpointProvider')]
    public function test_status_sort_follows_user_status_order_then_latest_update(string $endpoint): void
    {
        $offer = JobStatus::factory()->for($this->user)->create();
        $this->status->update(['order_column' => 2]);
        $offer->update(['order_column' => 1]);

        $oldApplied = $this->createJob(['updated_at' => now()->subDays(5)]);
        $newApplied = $this->createJob(['updated_at' => now()->subDay()]);
        $oldOffer = $this->createJob(['updated_at' => now()->subDays(4)], status: $offer);
        $newOffer = $this->createJob(['updated_at' => now()->subDays(2)], status: $offer);

        $this->assertJobIds(
            $this->getJson($this->listUrl($endpoint, 'sort=status')),
            [$newOffer->id, $oldOffer->id, $newApplied->id, $oldApplied->id],
        );
        $this->assertJobIds(
            $this->getJson($this->listUrl($endpoint, 'sort=-status')),
            [$newApplied->id, $oldApplied->id, $newOffer->id, $oldOffer->id],
        );
    }

    /**
     * @param  list<string>  $expectedTitles
     */
    #[DataProvider('sortProvider')]
    public function test_sorts_by_whitelisted_field(string $sort, array $expectedTitles): void
    {
        $this->createJob([
            'title' => 'a', 'company_name' => 'Zeta', 'location_city' => 'Munich', 'salary' => 90000,
            'created_at' => now()->subDays(5), 'updated_at' => now()->subDay(),
        ]);
        $this->createJob([
            'title' => 'b', 'company_name' => 'Alpha', 'location_city' => null, 'salary' => 50000,
            'created_at' => now()->subDays(1), 'updated_at' => now()->subDays(3),
        ]);
        $this->createJob([
            'title' => 'c', 'company_name' => 'Beta', 'location_city' => 'Berlin', 'salary' => null,
            'created_at' => now()->subDays(9), 'updated_at' => now()->subDays(2),
        ]);

        $response = $this->getJson('/api/v1/jobs' . ($sort === '' ? '' : "?sort={$sort}"));

        $response->assertOk();
        $this->assertSame($expectedTitles, $response->json('data.*.attributes.title'));
    }

    #[DataProvider('endpointProvider')]
    public function test_rejects_unknown_sort_with_422(string $endpoint): void
    {
        $this->getJson($this->listUrl($endpoint, 'sort=description'))
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '422')
            ->assertJsonPath('errors.0.source.parameter', 'sort')
            ->assertJsonPath('errors.0.detail', 'Допустимые значения sort: status, title, company_name, location_city, salary, created_at, updated_at, -status, -title, -company_name, -location_city, -salary, -created_at, -updated_at.');
    }

    #[DataProvider('invalidParameterProvider')]
    public function test_rejects_invalid_query_parameter_with_422(string $query, string $parameter): void
    {
        $this->getJson("/api/v1/jobs?{$query}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.parameter', $parameter);
    }

    #[DataProvider('endpointProvider')]
    public function test_rejects_unknown_include_with_400(string $endpoint): void
    {
        $this->getJson($this->listUrl($endpoint, 'include=skills,secrets'))
            ->assertStatus(400);
    }

    public function test_page_size_above_maximum_is_clamped_to_100(): void
    {
        $this->createJob();

        $this->getJson('/api/v1/jobs?page[size]=500')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_default_page_size_is_15(): void
    {
        $this->createJob();

        $this->getJson('/api/v1/jobs')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 15);
    }

    #[DataProvider('endpointProvider')]
    public function test_pages_do_not_overlap_when_sort_values_are_equal(string $endpoint): void
    {
        $sameMoment = now()->subDay();
        $jobIds = [];
        foreach (range(1, 7) as $ignored) {
            $jobIds[] = $this->createJob(['updated_at' => $sameMoment])->id;
        }

        $seen = [];
        foreach ([1, 2, 3] as $page) {
            $response = $this->getJson($this->listUrl($endpoint, "page[size]=3&page[number]={$page}"));
            $response->assertOk()->assertJsonPath('meta.total', 7);
            $seen = [...$seen, ...(array) $response->json('data.*.id')];
        }

        $this->assertSame(array_map(strval(...), array_reverse($jobIds)), $seen);
    }

    #[DataProvider('endpointProvider')]
    public function test_pagination_links_keep_filters_sort_include_and_size(string $endpoint): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->createJob(['title' => 'PHP Developer']);
        }
        $this->createJob(['title' => 'Go Developer']);

        $response = $this->getJson($this->listUrl($endpoint, 'filter[title]=PHP&sort=-title&include=skills&page[size]=2&page[number]=2'));

        $response->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);

        $expectedPages = ['first' => 1, 'last' => 3, 'prev' => 1, 'next' => 3];
        foreach ($expectedPages as $link => $pageNumber) {
            $url = $response->json("links.{$link}");
            $this->assertIsString($url);
            $this->assertStringStartsWith(url($this->listPath($endpoint)) . '?', $url);

            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->assertSame([
                'filter' => ['title' => 'PHP'],
                'sort' => '-title',
                'include' => 'skills',
                'page' => ['number' => (string) $pageNumber, 'size' => '2'],
            ], $query, "Ссылка {$link}");
        }

        $nextPage = $response->json('links.next');
        $this->assertIsString($nextPage);
        $this->getJson($nextPage)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.current_page', 3);
    }

    public function test_pagination_links_are_empty_at_edges(): void
    {
        $this->createJob();

        $this->getJson('/api/v1/jobs')
            ->assertOk()
            ->assertJsonPath('links.prev', null)
            ->assertJsonPath('links.next', null);
    }

    #[DataProvider('endpointProvider')]
    public function test_include_skills_links_each_job_and_includes_each_skill_once(string $endpoint): void
    {
        [$php, $laravel, $docker] = $this->createSkills(['PHP', 'Laravel', 'Docker']);
        $first = $this->createJob(['updated_at' => now()->subDay()], skills: [$php, $laravel]);
        $second = $this->createJob(['updated_at' => now()->subDays(2)], skills: [$php, $docker]);

        $response = $this->getJson($this->listUrl($endpoint, 'include=skills'));

        $response->assertOk();
        $this->assertJobIds($response, [$first->id, $second->id]);
        $this->assertEqualsCanonicalizing(
            [(string) $php->id, (string) $laravel->id],
            $response->json('data.0.relationships.skills.data.*.id'),
        );
        $this->assertEqualsCanonicalizing(
            [(string) $php->id, (string) $docker->id],
            $response->json('data.1.relationships.skills.data.*.id'),
        );

        /** @var list<array{type: string, id: string, attributes: array<string, mixed>}> $included */
        $included = $response->json('included');

        $includedSkills = array_values(array_filter($included, static fn (array $resource): bool => $resource['type'] === 'skills'));
        $this->assertCount(3, $includedSkills);
        $this->assertContains(['type' => 'skills', 'id' => (string) $php->id, 'attributes' => ['title' => 'PHP']], $includedSkills);

        $keys = array_map(static fn (array $resource): string => $resource['type'] . ':' . $resource['id'], $included);
        $this->assertSame(array_values(array_unique($keys)), $keys);
        $this->assertContains('job-statuses:' . $this->status->id, $keys);
        $this->assertContains('job-categories:' . $this->category->id, $keys);
    }

    #[DataProvider('endpointProvider')]
    public function test_without_include_returns_relationship_linkage_but_no_included(string $endpoint): void
    {
        [$php] = $this->createSkills(['PHP']);
        $this->createJob(skills: [$php]);

        $response = $this->getJson($this->listUrl($endpoint));

        $response->assertOk()
            ->assertJsonMissingPath('included')
            ->assertJsonPath('data.0.relationships.skills.data', [['type' => 'skills', 'id' => (string) $php->id]])
            ->assertJsonPath('data.0.relationships.status.data', ['type' => 'job-statuses', 'id' => (string) $this->status->id])
            ->assertJsonPath('data.0.relationships.category.data', ['type' => 'job-categories', 'id' => (string) $this->category->id]);
    }

    public function test_list_and_detail_expose_same_attributes(): void
    {
        $job = $this->createJob([
            'uuid' => fake()->uuid(),
            'description' => 'Описание',
            'job_url' => 'https://example.com/jobs/1',
            'resume_version_url' => 'https://example.com/resume/v2',
            'location_city' => 'Berlin',
            'salary' => 85000,
            'is_favorite' => true,
        ]);

        $listAttributes = $this->getJson('/api/v1/jobs')->assertOk()->json('data.0.attributes');
        $detailAttributes = $this->getJson("/api/v1/jobs/{$job->id}")->assertOk()->json('data.attributes');

        $this->assertIsArray($listAttributes);
        $this->assertSame($detailAttributes, $listAttributes);
        $this->assertSame([
            'uuid', 'title', 'company_name', 'description', 'job_url', 'resume_version_url',
            'location_city', 'salary', 'is_favorite', 'created_at', 'updated_at',
        ], array_keys($listAttributes));
        $this->assertSame('https://example.com/resume/v2', $listAttributes['resume_version_url']);
    }

    public function test_include_company_info_matches_city_and_empty_city_exactly(): void
    {
        $withoutCity = $this->createJob(['company_name' => 'Acme', 'location_city' => null, 'created_at' => now()->subDays(2)]);
        $inMunich = $this->createJob(['company_name' => 'Acme', 'location_city' => 'Munich', 'created_at' => now()->subDay()]);
        $global = CompanyInfo::query()->create(['name' => 'Acme', 'city' => null, 'info' => ['summary' => 'Без города']]);
        CompanyInfo::query()->create(['name' => 'Acme', 'city' => 'Berlin', 'info' => ['summary' => 'Берлин']]);

        $response = $this->getJson('/api/v1/jobs?include=company-info&sort=created_at');

        $this->assertJobIds($response, [$withoutCity->id, $inMunich->id]);
        $response->assertJsonPath('data.0.relationships.company-info.data.id', (string) $global->id)
            ->assertJsonPath('data.1.relationships.company-info.data', null);
    }

    public function test_include_company_info_adds_matching_company(): void
    {
        $job = $this->createJob(['company_name' => 'Example GmbH', 'location_city' => 'Berlin']);
        $this->createJob(['company_name' => 'Unknown AG', 'location_city' => 'Berlin']);
        $company = CompanyInfo::query()->create([
            'name' => 'Example GmbH',
            'city' => 'Berlin',
            'info' => ['summary' => 'Производитель ПО'],
        ]);

        $response = $this->getJson('/api/v1/jobs?include=company-info&sort=created_at');

        $response->assertOk()
            ->assertJsonPath('data.0.id', (string) $job->id)
            ->assertJsonPath('data.0.relationships.company-info.data', ['type' => 'company-infos', 'id' => (string) $company->id])
            ->assertJsonPath('data.1.relationships.company-info.data', null);
        $this->assertContains('company-infos', (array) $response->json('included.*.type'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<Skill>  $skills
     */
    private function createJob(
        array $attributes = [],
        ?JobStatus $status = null,
        ?JobCategory $category = null,
        array $skills = [],
    ): Job {
        $job = Job::factory()
            ->for($this->user)
            ->for($status ?? $this->status, 'status')
            ->for($category ?? $this->category, 'category')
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

    /**
     * Значения остальных текстовых полей, чтобы совпадение было только в проверяемом.
     *
     * @return array<string, string>
     */
    private function otherFieldsThan(string $field, string $value): array
    {
        return array_diff_key(
            ['title' => $value, 'company_name' => $value, 'location_city' => $value],
            [$field => true],
        );
    }

    private function listPath(string $endpoint): string
    {
        return $endpoint === 'category'
            ? "/api/v1/job-categories/{$this->category->id}/jobs"
            : '/api/v1/jobs';
    }

    private function listUrl(string $endpoint, string $query = ''): string
    {
        return $this->listPath($endpoint) . ($query === '' ? '' : "?{$query}");
    }

    /**
     * @param  TestResponse<Response>  $response
     * @param  list<int>  $expectedIds
     */
    private function assertJobIds(TestResponse $response, array $expectedIds): void
    {
        $response->assertOk();

        $this->assertSame(
            array_map(strval(...), $expectedIds),
            $response->json('data.*.id'),
        );
    }
}
