<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\Catalog\ListCategoryJobsTool;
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
use App\Mcp\Tools\Jobs\MoveJobStatusTool;
use App\Mcp\Tools\Jobs\ShareJobTool;
use App\Mcp\Tools\Jobs\ShowJobTool;
use App\Mcp\Tools\Jobs\ToggleJobFavoriteTool;
use App\Mcp\Tools\Jobs\UpdateJobTool;
use App\Mcp\Tools\Shopping\CreateShoppingItemTool;
use App\Mcp\Tools\Shopping\CreateShoppingListTool;
use App\Mcp\Tools\Shopping\DeleteAllItemsTool;
use App\Mcp\Tools\Shopping\DeleteFolderTool;
use App\Mcp\Tools\Shopping\DeleteShoppingItemTool;
use App\Mcp\Tools\Shopping\DeleteShoppingListTool;
use App\Mcp\Tools\Shopping\ListFolderShoppingListsTool;
use App\Mcp\Tools\Shopping\ListShoppingListItemsTool;
use App\Mcp\Tools\Shopping\SendShoppingListEmailTool;
use App\Mcp\Tools\Shopping\ShowFolderTool;
use App\Mcp\Tools\Shopping\ShowShoppingItemTool;
use App\Mcp\Tools\Shopping\ShowShoppingListTool;
use App\Mcp\Tools\Shopping\UncrossAllItemsTool;
use App\Mcp\Tools\Shopping\UpdateFolderTool;
use App\Mcp\Tools\Shopping\UpdateShoppingItemTool;
use App\Mcp\Tools\Shopping\UpdateShoppingListTool;
use App\Models\Contact;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobComment;
use App\Models\JobStatus;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Skill;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Tool;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithMcpTools;
use Tests\TestCase;

/**
 * Проверки владельца, как в REST API: чужие объекты — «Доступ запрещён», несуществующие — «Не найдено».
 */
final class McpToolAccessTest extends TestCase
{
    use InteractsWithMcpTools;
    use RefreshDatabase;

    private const string FORBIDDEN = 'Доступ запрещён';

    /**
     * Инструменты с ID объекта владельца; данные строятся для чужого аккаунта.
     *
     * @return iterable<string, array{class-string<Tool>, Closure(User): array<string, int|string>}>
     */
    public static function toolsWithForeignObject(): iterable
    {
        $job = static fn (User $owner): array => ['job_id' => self::job($owner)->id];
        $folder = static fn (User $owner): array => ['folder_id' => Folder::factory()->for($owner)->create()->id];
        $list = static fn (User $owner): array => ['list_id' => ShoppingList::factory()->for($owner)->create()->id];
        $item = static fn (User $owner): array => ['item_id' => ShoppingItem::factory()->for($owner)->create()->id];

        yield 'show-job' => [ShowJobTool::class, $job];
        yield 'update-job' => [UpdateJobTool::class, static fn (User $owner): array => [...$job($owner), 'title' => 'Взлом']];
        yield 'delete-job' => [DeleteJobTool::class, $job];
        yield 'move-job-status' => [MoveJobStatusTool::class, static fn (User $owner): array => [
            ...$job($owner),
            'status_id' => JobStatus::factory()->for($owner)->create()->id,
        ]];
        yield 'toggle-job-favorite' => [ToggleJobFavoriteTool::class, $job];
        yield 'share-job' => [ShareJobTool::class, $job];
        yield 'show-job-category' => [ShowJobCategoryTool::class, static fn (User $owner): array => [
            'job_category_id' => JobCategory::factory()->for($owner)->create()->id,
        ]];
        yield 'list-category-jobs' => [ListCategoryJobsTool::class, static fn (User $owner): array => [
            'job_category_id' => JobCategory::factory()->for($owner)->create()->id,
        ]];
        yield 'list-job-comments' => [ListJobCommentsTool::class, $job];
        yield 'create-job-comment' => [CreateJobCommentTool::class, static fn (User $owner): array => [...$job($owner), 'body' => 'Текст']];
        yield 'list-job-documents' => [ListJobDocumentsTool::class, $job];
        yield 'list-job-contacts' => [ListJobContactsTool::class, $job];
        yield 'create-job-contact' => [CreateJobContactTool::class, static fn (User $owner): array => [
            ...$job($owner),
            'first_name' => 'Анна',
            'last_name' => 'Иванова',
        ]];
        yield 'delete-job-contact' => [DeleteJobContactTool::class, static function (User $owner): array {
            $contact = Contact::factory()->for(self::job($owner))->for($owner)->create();

            return ['job_id' => $contact->job_id, 'contact_id' => $contact->id];
        }];
        yield 'analyze-company' => [AnalyzeCompanyTool::class, $job];
        yield 'find-contacts' => [FindContactsTool::class, $job];
        yield 'show-folder' => [ShowFolderTool::class, $folder];
        yield 'update-folder' => [UpdateFolderTool::class, static fn (User $owner): array => [...$folder($owner), 'name' => 'Взлом']];
        yield 'delete-folder' => [DeleteFolderTool::class, $folder];
        yield 'list-folder-shopping-lists' => [ListFolderShoppingListsTool::class, $folder];
        yield 'show-shopping-list' => [ShowShoppingListTool::class, $list];
        yield 'update-shopping-list' => [UpdateShoppingListTool::class, static fn (User $owner): array => [...$list($owner), 'name' => 'Взлом']];
        yield 'delete-shopping-list' => [DeleteShoppingListTool::class, $list];
        yield 'send-shopping-list-email' => [SendShoppingListEmailTool::class, static fn (User $owner): array => [
            ...$list($owner),
            'email' => 'someone@example.com',
        ]];
        yield 'list-shopping-list-items' => [ListShoppingListItemsTool::class, $list];
        yield 'delete-all-items' => [DeleteAllItemsTool::class, $list];
        yield 'uncross-all-items' => [UncrossAllItemsTool::class, $list];
        yield 'show-shopping-item' => [ShowShoppingItemTool::class, $item];
        yield 'update-shopping-item' => [UpdateShoppingItemTool::class, static fn (User $owner): array => [...$item($owner), 'name' => 'Взлом']];
        yield 'delete-shopping-item' => [DeleteShoppingItemTool::class, $item];
    }

    /**
     * Ссылки на чужие объекты внутри аргументов записи.
     *
     * @return iterable<string, array{class-string<Tool>, Closure(User, User): array<string, int|string>}>
     */
    public static function toolsWithForeignReference(): iterable
    {
        yield 'move-job-status в чужой статус' => [MoveJobStatusTool::class, static fn (User $user, User $owner): array => [
            'job_id' => self::job($user)->id,
            'status_id' => JobStatus::factory()->for($owner)->create()->id,
        ]];
        yield 'create-shopping-list в чужой папке' => [CreateShoppingListTool::class, static fn (User $user, User $owner): array => [
            'folder_id' => Folder::factory()->for($owner)->create()->id,
            'name' => 'Продукты',
        ]];
        yield 'update-shopping-list в чужую папку' => [UpdateShoppingListTool::class, static fn (User $user, User $owner): array => [
            'list_id' => ShoppingList::factory()->for($user)->create()->id,
            'folder_id' => Folder::factory()->for($owner)->create()->id,
        ]];
        yield 'create-shopping-item в чужом списке' => [CreateShoppingItemTool::class, static fn (User $user, User $owner): array => [
            'shopping_list_id' => ShoppingList::factory()->for($owner)->create()->id,
            'name' => 'Молоко',
        ]];
    }

    private static function job(User $owner): Job
    {
        return Job::factory()
            ->for($owner)
            ->for(JobStatus::factory()->for($owner), 'status')
            ->for(JobCategory::factory()->for($owner), 'category')
            ->create();
    }

    /**
     * @param  class-string<Tool>  $tool
     * @param  Closure(User): array<string, int|string>  $arguments
     */
    #[DataProvider('toolsWithForeignObject')]
    public function test_foreign_object_is_forbidden_and_left_unchanged(string $tool, Closure $arguments): void
    {
        Queue::fake();
        Mail::fake();
        $owner = User::factory()->premium()->create();
        $args = $arguments($owner);
        $snapshot = $this->ownerData($owner);

        $this->callTool(User::factory()->premium()->create(), $tool, $args)->assertHasErrors([self::FORBIDDEN]);

        $this->assertSame($snapshot, $this->ownerData($owner));
        Queue::assertNothingPushed();
    }

    /**
     * @param  class-string<Tool>  $tool
     * @param  Closure(User, User): array<string, int|string>  $arguments
     */
    #[DataProvider('toolsWithForeignReference')]
    public function test_foreign_reference_in_arguments_is_forbidden(string $tool, Closure $arguments): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();

        $this->callTool($user, $tool, $arguments($user, $owner))->assertHasErrors([self::FORBIDDEN]);
    }

    public function test_job_write_rejects_status_category_and_skill_of_another_user(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();

        $this->callTool($user, CreateJobTool::class, [
            'title' => 'Backend',
            'company_name' => 'ACME',
            'job_status_id' => JobStatus::factory()->for($owner)->create()->id,
            'job_category_id' => JobCategory::factory()->for($owner)->create()->id,
            'skill_ids' => [Skill::factory()->for($owner)->create()->id],
        ])->assertHasErrors([
            'Статус не найден среди статусов пользователя.',
            'Категория не найдена среди категорий пользователя.',
            'Навык не найден среди навыков пользователя.',
        ]);

        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_contact_of_another_job_is_not_found(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->for(self::job($user))->for($user)->create();

        $this->callTool($user, DeleteJobContactTool::class, [
            'job_id' => self::job($user)->id,
            'contact_id' => $contact->id,
        ])->assertHasErrors(['Не найдено']);

        $this->assertModelExists($contact);
    }

    public function test_missing_and_soft_deleted_objects_are_not_found(): void
    {
        $user = User::factory()->create();
        $deletedJob = self::job($user);
        $deletedJob->delete();

        $this->callTool($user, ShowJobTool::class, ['job_id' => 999_999])->assertHasErrors(['Не найдено']);
        $this->callTool($user, ShowJobTool::class, ['job_id' => $deletedJob->id])->assertHasErrors(['Не найдено']);
        $this->callTool($user, ShowShoppingListTool::class, ['list_id' => 999_999])->assertHasErrors(['Не найдено']);
    }

    /**
     * Снимок данных владельца: инструмент с чужим ID не должен их менять.
     *
     * @return array<string, mixed>
     */
    private function ownerData(User $owner): array
    {
        return [
            'jobs' => Job::withTrashed()->whereBelongsTo($owner)->get()->toArray(),
            'contacts' => Contact::query()->whereBelongsTo($owner)->get()->toArray(),
            'comments' => JobComment::query()->whereBelongsTo($owner)->get()->toArray(),
            'folders' => Folder::query()->whereBelongsTo($owner)->get()->toArray(),
            'lists' => ShoppingList::query()->whereBelongsTo($owner)->get()->toArray(),
            'items' => ShoppingItem::query()->whereBelongsTo($owner)->get()->toArray(),
        ];
    }
}
