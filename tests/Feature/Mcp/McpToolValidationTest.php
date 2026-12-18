<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\Catalog\CreateSkillTool;
use App\Mcp\Tools\Catalog\ListCategoryJobsTool;
use App\Mcp\Tools\Catalog\ListJobStatusesTool;
use App\Mcp\Tools\Catalog\ListSkillsTool;
use App\Mcp\Tools\Catalog\ShowJobCategoryTool;
use App\Mcp\Tools\Insights\AnalyzeCompanyTool;
use App\Mcp\Tools\Insights\FindContactsTool;
use App\Mcp\Tools\JobDetails\CreateJobCommentTool;
use App\Mcp\Tools\JobDetails\CreateJobContactTool;
use App\Mcp\Tools\JobDetails\DeleteJobContactTool;
use App\Mcp\Tools\JobDetails\ListJobCommentsTool;
use App\Mcp\Tools\JobDetails\ListJobContactsTool;
use App\Mcp\Tools\JobDetails\ListJobDocumentsTool;
use App\Mcp\Tools\Jobs\CreateJobTool;
use App\Mcp\Tools\Jobs\DeleteJobTool;
use App\Mcp\Tools\Jobs\ListJobsTool;
use App\Mcp\Tools\Jobs\MoveJobStatusTool;
use App\Mcp\Tools\Jobs\ShareJobTool;
use App\Mcp\Tools\Jobs\ShowJobTool;
use App\Mcp\Tools\Jobs\ToggleJobFavoriteTool;
use App\Mcp\Tools\Jobs\UpdateJobTool;
use App\Mcp\Tools\Shopping\CreateFolderTool;
use App\Mcp\Tools\Shopping\CreateShoppingItemTool;
use App\Mcp\Tools\Shopping\CreateShoppingListTool;
use App\Mcp\Tools\Shopping\DeleteAllItemsTool;
use App\Mcp\Tools\Shopping\DeleteFolderTool;
use App\Mcp\Tools\Shopping\DeleteShoppingItemTool;
use App\Mcp\Tools\Shopping\DeleteShoppingListTool;
use App\Mcp\Tools\Shopping\ListFolderShoppingListsTool;
use App\Mcp\Tools\Shopping\ListFoldersTool;
use App\Mcp\Tools\Shopping\ListShoppingListItemsTool;
use App\Mcp\Tools\Shopping\ListShoppingListsTool;
use App\Mcp\Tools\Shopping\SendShoppingListEmailTool;
use App\Mcp\Tools\Shopping\ShowFolderTool;
use App\Mcp\Tools\Shopping\ShowShoppingItemTool;
use App\Mcp\Tools\Shopping\ShowShoppingListTool;
use App\Mcp\Tools\Shopping\UncrossAllItemsTool;
use App\Mcp\Tools\Shopping\UpdateFolderTool;
use App\Mcp\Tools\Shopping\UpdateShoppingItemTool;
use App\Mcp\Tools\Shopping\UpdateShoppingListTool;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobStatus;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Skill;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Tool;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithMcpTools;
use Tests\TestCase;

/**
 * Ошибки валидации приходят как ошибка инструмента с именами его аргументов (а не полей REST-запроса).
 */
final class McpToolValidationTest extends TestCase
{
    use InteractsWithMcpTools;
    use RefreshDatabase;

    /**
     * @return iterable<string, array{class-string<Tool>, Closure(User): array<string, mixed>, list<string>}>
     */
    public static function invalidCalls(): iterable
    {
        $none = static fn (User $user): array => [];
        $job = static fn (User $user): array => ['job_id' => self::job($user)->id];
        $list = static fn (User $user): array => ['list_id' => ShoppingList::factory()->for($user)->create()->id];

        yield 'list-jobs: sort' => [ListJobsTool::class, static fn (User $user): array => ['sort' => 'salary_desc'], ['"sort"']];
        yield 'list-jobs: page_size' => [ListJobsTool::class, static fn (User $user): array => ['page_size' => 0], ['"page_size"']];
        yield 'list-jobs: filter_date_from' => [ListJobsTool::class, static fn (User $user): array => ['filter_date_from' => 'вчера'], ['"filter_date_from"']];
        yield 'list-jobs: filter_skills_match' => [ListJobsTool::class, static fn (User $user): array => ['filter_skills_match' => 'some'], ['"filter_skills_match"']];
        yield 'create-job: обязательные поля' => [CreateJobTool::class, $none, ['"title"', '"company_name"', '"job_status_id"', '"job_category_id"']];
        yield 'create-job: skills и skill_ids вместе' => [CreateJobTool::class, static fn (User $user): array => [
            ...self::jobFields($user),
            'skill_ids' => [Skill::factory()->for($user)->create()->id],
            'skills' => ['PHP'],
        ], ['Передайте навыки']];
        yield 'create-job: длинный навык' => [CreateJobTool::class, static fn (User $user): array => [
            ...self::jobFields($user),
            'skills' => [str_repeat('я', 51)],
        ], ['"skills.0"']];
        yield 'show-job: job_id' => [ShowJobTool::class, static fn (User $user): array => ['job_id' => 'abc'], ['"job_id"']];
        yield 'show-job: include' => [ShowJobTool::class, static fn (User $user): array => [...$job($user), 'include' => 'salary'], ['include']];
        yield 'update-job: salary' => [UpdateJobTool::class, static fn (User $user): array => [...$job($user), 'salary' => -5], ['"salary"']];
        yield 'update-job: job_url' => [UpdateJobTool::class, static fn (User $user): array => [...$job($user), 'job_url' => 'not a url'], ['"job_url"']];
        yield 'delete-job: job_id' => [DeleteJobTool::class, $none, ['"job_id"']];
        yield 'move-job-status: status_id' => [MoveJobStatusTool::class, $job, ['"status_id"']];
        yield 'toggle-job-favorite: job_id' => [ToggleJobFavoriteTool::class, $none, ['"job_id"']];
        yield 'share-job: job_id' => [ShareJobTool::class, $none, ['"job_id"']];
        yield 'show-job-category: job_category_id' => [ShowJobCategoryTool::class, $none, ['"job_category_id"']];
        yield 'list-category-jobs: job_category_id' => [ListCategoryJobsTool::class, $none, ['"job_category_id"']];
        yield 'list-category-jobs: sort' => [ListCategoryJobsTool::class, static fn (User $user): array => [
            'job_category_id' => JobCategory::factory()->for($user)->create()->id,
            'sort' => 'random',
        ], ['"sort"']];
        yield 'list-job-statuses: filter_job_category_id' => [ListJobStatusesTool::class, static fn (User $user): array => ['filter_job_category_id' => 0], ['"filter_job_category_id"']];
        yield 'list-skills: sort' => [ListSkillsTool::class, static fn (User $user): array => ['sort' => 'jobs_count'], ['"sort"']];
        yield 'create-skill: title' => [CreateSkillTool::class, static fn (User $user): array => ['title' => str_repeat('я', 51)], ['"title"']];
        yield 'list-job-comments: job_id' => [ListJobCommentsTool::class, $none, ['"job_id"']];
        yield 'create-job-comment: body' => [CreateJobCommentTool::class, $job, ['"body"']];
        yield 'list-job-documents: job_id' => [ListJobDocumentsTool::class, $none, ['"job_id"']];
        yield 'list-job-contacts: job_id' => [ListJobContactsTool::class, $none, ['"job_id"']];
        yield 'create-job-contact: email' => [CreateJobContactTool::class, static fn (User $user): array => [
            ...$job($user),
            'first_name' => 'Анна',
            'last_name' => 'Иванова',
            'email' => 'не почта',
        ], ['"email"']];
        yield 'delete-job-contact: contact_id' => [DeleteJobContactTool::class, $job, ['"contact_id"']];
        yield 'analyze-company: job_id' => [AnalyzeCompanyTool::class, $none, ['"job_id"']];
        yield 'find-contacts: job_id' => [FindContactsTool::class, $none, ['"job_id"']];
        yield 'list-folders: include' => [ListFoldersTool::class, static fn (User $user): array => ['include' => 'items'], ['Недопустимые include: items']];
        yield 'create-folder: name' => [CreateFolderTool::class, $none, ['"name"']];
        yield 'show-folder: folder_id' => [ShowFolderTool::class, $none, ['"folder_id"']];
        yield 'update-folder: order_column' => [UpdateFolderTool::class, static fn (User $user): array => [
            'folder_id' => Folder::factory()->for($user)->create()->id,
            'order_column' => -1,
        ], ['"order_column"']];
        yield 'delete-folder: folder_id' => [DeleteFolderTool::class, $none, ['"folder_id"']];
        yield 'list-folder-shopping-lists: folder_id' => [ListFolderShoppingListsTool::class, $none, ['"folder_id"']];
        yield 'list-shopping-lists: include' => [ListShoppingListsTool::class, static fn (User $user): array => ['include' => 'owner'], ['Недопустимые include: owner']];
        yield 'create-shopping-list: name' => [CreateShoppingListTool::class, $none, ['"name"']];
        yield 'show-shopping-list: list_id' => [ShowShoppingListTool::class, $none, ['"list_id"']];
        yield 'update-shopping-list: is_public' => [UpdateShoppingListTool::class, static fn (User $user): array => [...$list($user), 'is_public' => 'maybe'], ['"is_public"']];
        yield 'delete-shopping-list: list_id' => [DeleteShoppingListTool::class, $none, ['"list_id"']];
        yield 'send-shopping-list-email: email' => [SendShoppingListEmailTool::class, static fn (User $user): array => [...$list($user), 'email' => 'не почта'], ['"email"']];
        yield 'create-shopping-item: quantity' => [CreateShoppingItemTool::class, static fn (User $user): array => [
            'shopping_list_id' => ShoppingList::factory()->for($user)->create()->id,
            'name' => 'Молоко',
            'quantity' => 0,
        ], ['"quantity"']];
        yield 'show-shopping-item: include' => [ShowShoppingItemTool::class, static fn (User $user): array => [
            'item_id' => ShoppingItem::factory()->for($user)->create()->id,
            'include' => 'folder',
        ], ['Недопустимые include: folder']];
        yield 'update-shopping-item: price' => [UpdateShoppingItemTool::class, static fn (User $user): array => [
            'item_id' => ShoppingItem::factory()->for($user)->create()->id,
            'price' => -1,
        ], ['"price"']];
        yield 'delete-shopping-item: item_id' => [DeleteShoppingItemTool::class, $none, ['"item_id"']];
        yield 'list-shopping-list-items: list_id' => [ListShoppingListItemsTool::class, $none, ['"list_id"']];
        yield 'delete-all-items: list_id' => [DeleteAllItemsTool::class, $none, ['"list_id"']];
        yield 'uncross-all-items: list_id' => [UncrossAllItemsTool::class, $none, ['"list_id"']];
    }

    /**
     * @return iterable<string, array{bool|float|string}>
     */
    public static function malformedIds(): iterable
    {
        yield 'true' => [true];
        yield 'дробное число' => [1.0];
        yield 'строка не из цифр' => ['1abc'];
        yield 'пустая строка' => [''];
        yield 'больше PHP_INT_MAX' => ['9223372036854775808'];
    }

    /**
     * @return iterable<string, array{list<string|null>}>
     */
    public static function blankSkillIds(): iterable
    {
        yield 'пустая строка' => [['']];
        yield 'пробелы' => [[' ']];
        yield 'null' => [[null]];
    }

    private static function job(User $user): Job
    {
        return Job::factory()
            ->for($user)
            ->for(JobStatus::factory()->for($user), 'status')
            ->for(JobCategory::factory()->for($user), 'category')
            ->create();
    }

    /**
     * @return array{title: string, company_name: string, job_status_id: int, job_category_id: int}
     */
    private static function jobFields(User $user): array
    {
        return [
            'title' => 'Backend-разработчик',
            'company_name' => 'ACME',
            'job_status_id' => JobStatus::factory()->for($user)->create()->id,
            'job_category_id' => JobCategory::factory()->for($user)->create()->id,
        ];
    }

    /**
     * @param  class-string<Tool>  $tool
     * @param  Closure(User): array<string, mixed>  $arguments
     * @param  list<string>  $expectedErrors
     */
    #[DataProvider('invalidCalls')]
    public function test_invalid_arguments_return_tool_error(string $tool, Closure $arguments, array $expectedErrors): void
    {
        $user = User::factory()->create();

        $this->callTool($user, $tool, $arguments($user))->assertHasErrors($expectedErrors);
    }

    /**
     * laravel/mcp не проверяет аргументы по схеме, а нестрогое правило integer пропускает true,
     * который база превращает в 1: такой ID не должен задеть запись с ID 1.
     */
    #[DataProvider('malformedIds')]
    public function test_malformed_id_is_rejected_before_any_change(bool|float|string $id): void
    {
        $user = User::factory()->create();
        $list = ShoppingList::factory()->for($user)->create(['id' => 1]);
        ShoppingItem::factory()->count(2)->for($user)->for($list)->create();

        $this->callTool($user, DeleteAllItemsTool::class, ['list_id' => $id])->assertHasErrors(['"list_id"']);

        $this->assertSame(2, $list->items()->count());
    }

    public function test_numeric_string_ids_are_accepted(): void
    {
        $user = User::factory()->create();
        $job = self::job($user);
        $status = JobStatus::factory()->for($user)->create();

        $this->callTool($user, ShowJobTool::class, ['job_id' => (string) $job->id])->assertOk();
        $this->callTool($user, MoveJobStatusTool::class, ['job_id' => (string) $job->id, 'status_id' => (string) $status->id])->assertOk();

        $this->assertSame($status->id, $job->refresh()->job_status_id);
    }

    /**
     * Пустой элемент не превращается в «удалить все навыки»: удаляет их только явный [].
     *
     * @param  list<string|null>  $skillIds
     */
    #[DataProvider('blankSkillIds')]
    public function test_blank_skill_ids_leave_skills_untouched(array $skillIds): void
    {
        $user = User::factory()->create();
        $job = self::job($user);
        $job->skills()->attach(Skill::factory()->for($user)->create());

        $this->callTool($user, UpdateJobTool::class, ['job_id' => $job->id, 'skill_ids' => $skillIds])
            ->assertHasErrors(['"skill_ids.0"']);

        $this->assertSame(1, $job->skills()->count());
    }

    public function test_strings_inside_arrays_are_trimmed_like_http_input(): void
    {
        $user = User::factory()->create();
        $job = self::job($user);

        $this->callTool($user, UpdateJobTool::class, ['job_id' => $job->id, 'skills' => ['  Laravel  ']])->assertOk();

        $this->assertSame(['Laravel'], $job->skills()->pluck('title')->all());
    }

    public function test_validation_messages_use_tool_argument_names(): void
    {
        $user = User::factory()->create();

        $this->callTool($user, CreateFolderTool::class, ['icon' => '🛒'])
            ->assertHasErrors(['Ошибка валидации аргументов.', 'The name field is required.'])
            ->assertDontSee('data.attributes');

        $this->callTool($user, ListJobsTool::class, ['page_size' => 0])
            ->assertHasErrors(['"page_size"', 'The page size field must be at least 1.'])
            ->assertDontSee('page.size');
    }
}
