<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Jobs\AnalyzeCompanyJob;
use App\Jobs\FindContactsJob;
use App\Mcp\Tools\Catalog\CreateSkillTool;
use App\Mcp\Tools\Insights\AnalyzeCompanyTool;
use App\Mcp\Tools\Insights\FindContactsTool;
use App\Mcp\Tools\JobDetails\CreateJobCommentTool;
use App\Mcp\Tools\JobDetails\CreateJobContactTool;
use App\Mcp\Tools\JobDetails\DeleteJobContactTool;
use App\Mcp\Tools\Jobs\CreateJobTool;
use App\Mcp\Tools\Jobs\DeleteJobTool;
use App\Mcp\Tools\Jobs\MoveJobStatusTool;
use App\Mcp\Tools\Jobs\ShareJobTool;
use App\Mcp\Tools\Jobs\ToggleJobFavoriteTool;
use App\Mcp\Tools\Jobs\UpdateJobTool;
use App\Mcp\Tools\Shopping\CreateFolderTool;
use App\Mcp\Tools\Shopping\CreateShoppingItemTool;
use App\Mcp\Tools\Shopping\CreateShoppingListTool;
use App\Mcp\Tools\Shopping\DeleteAllItemsTool;
use App\Mcp\Tools\Shopping\DeleteFolderTool;
use App\Mcp\Tools\Shopping\DeleteShoppingItemTool;
use App\Mcp\Tools\Shopping\DeleteShoppingListTool;
use App\Mcp\Tools\Shopping\SendShoppingListEmailTool;
use App\Mcp\Tools\Shopping\UncrossAllItemsTool;
use App\Mcp\Tools\Shopping\UpdateFolderTool;
use App\Mcp\Tools\Shopping\UpdateShoppingItemTool;
use App\Mcp\Tools\Shopping\UpdateShoppingListTool;
use App\Models\Contact;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobStatus;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\Support\InteractsWithMcpTools;
use Tests\TestCase;

/**
 * Инструменты записи меняют данные через те же Actions, что и REST API.
 */
final class McpWriteToolsTest extends TestCase
{
    use InteractsWithMcpTools;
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
    }

    public function test_create_job_with_skills_by_title(): void
    {
        $existing = Skill::factory()->for($this->user)->create(['title' => 'PHP']);

        $document = $this->toolDocument($this->callTool($this->user, CreateJobTool::class, [
            'title' => 'Backend-разработчик',
            'company_name' => 'ACME',
            'job_status_id' => $this->status->id,
            'job_category_id' => $this->category->id,
            'salary' => 5000,
            'skills' => ['php', 'Laravel'],
        ]));

        $job = Job::query()->sole();
        $this->assertSame((string) $job->id, data_get($document, 'data.id'));
        $this->assertSame('Backend-разработчик', data_get($document, 'data.attributes.title'));
        $this->assertSame($this->user->id, $job->user_id);
        $this->assertEqualsCanonicalizing([$existing->id, Skill::query()->where('title', 'Laravel')->value('id')], $job->skills()->pluck('skills.id')->all());
    }

    public function test_update_job_changes_only_passed_fields_and_clears_skills(): void
    {
        $job = $this->job(['title' => 'Старое', 'company_name' => 'ACME', 'description' => 'Описание']);
        $job->skills()->attach(Skill::factory()->for($this->user)->create());

        $this->callTool($this->user, UpdateJobTool::class, ['job_id' => $job->id, 'title' => 'Новое', 'skills' => []])->assertOk();

        $job->refresh();
        $this->assertSame('Новое', $job->title);
        $this->assertSame('ACME', $job->company_name);
        $this->assertSame('Описание', $job->description);
        $this->assertSame(0, $job->skills()->count());

        $this->callTool($this->user, UpdateJobTool::class, ['job_id' => $job->id, 'description' => ''])->assertOk();
        $this->assertNull($job->refresh()->description);
    }

    public function test_job_state_tools(): void
    {
        $job = $this->job();
        $newStatus = JobStatus::factory()->for($this->user)->create();

        $this->callTool($this->user, MoveJobStatusTool::class, ['job_id' => $job->id, 'status_id' => $newStatus->id])->assertOk();
        $this->assertSame($newStatus->id, $job->refresh()->job_status_id);

        $this->callTool($this->user, ToggleJobFavoriteTool::class, ['job_id' => $job->id])->assertOk();
        $this->assertTrue($job->refresh()->is_favorite);

        $uuid = data_get($this->toolDocument($this->callTool($this->user, ShareJobTool::class, ['job_id' => $job->id])), 'data.attributes.uuid');
        $this->assertIsString($uuid);
        $this->assertSame($uuid, $job->refresh()->uuid);
        $this->assertSame($uuid, data_get($this->toolDocument($this->callTool($this->user, ShareJobTool::class, ['job_id' => $job->id])), 'data.attributes.uuid'));

        $this->assertSame(['success' => true], $this->toolDocument($this->callTool($this->user, DeleteJobTool::class, ['job_id' => $job->id])));
        $this->assertSoftDeleted($job);
    }

    public function test_create_skill_returns_existing_skill_case_insensitively(): void
    {
        $first = $this->toolDocument($this->callTool($this->user, CreateSkillTool::class, ['title' => 'Docker']));
        $second = $this->toolDocument($this->callTool($this->user, CreateSkillTool::class, ['title' => 'docker']));

        $this->assertSame(data_get($first, 'data.id'), data_get($second, 'data.id'));
        $this->assertSame(1, Skill::query()->whereBelongsTo($this->user)->count());
    }

    public function test_job_comment_and_contacts(): void
    {
        $job = $this->job();

        $comment = $this->toolDocument($this->callTool($this->user, CreateJobCommentTool::class, ['job_id' => $job->id, 'body' => 'Позвонить в пятницу']));
        $this->assertSame($this->user->name, data_get($comment, 'data.attributes.author_name'));
        $this->assertDatabaseHas('job_comments', ['job_id' => $job->id, 'user_id' => $this->user->id, 'body' => 'Позвонить в пятницу']);

        $this->callTool($this->user, CreateJobContactTool::class, [
            'job_id' => $job->id,
            'first_name' => 'Анна',
            'last_name' => 'Иванова',
            'email' => 'anna@example.com',
        ])->assertOk();
        $contact = Contact::query()->sole();
        $this->assertSame([$job->id, $this->user->id, 'anna@example.com'], [$contact->job_id, $contact->user_id, $contact->email]);

        $this->callTool($this->user, DeleteJobContactTool::class, ['job_id' => $job->id, 'contact_id' => $contact->id])->assertOk();
        $this->assertModelMissing($contact);
    }

    public function test_ai_tools_queue_jobs_only_for_premium(): void
    {
        Queue::fake();
        $job = $this->job();

        $this->callTool($this->user, AnalyzeCompanyTool::class, ['job_id' => $job->id])
            ->assertHasErrors(['Данная функция доступна только для Premium аккаунтов']);
        $this->callTool($this->user, FindContactsTool::class, ['job_id' => $job->id])
            ->assertHasErrors(['Данная функция доступна только для Premium аккаунтов']);
        Queue::assertNothingPushed();

        $this->user->update(['is_premium' => true]);

        $this->callTool($this->user, AnalyzeCompanyTool::class, ['job_id' => $job->id])->assertOk();
        $this->callTool($this->user, FindContactsTool::class, ['job_id' => $job->id])->assertOk();
        Queue::assertPushed(AnalyzeCompanyJob::class);
        Queue::assertPushed(FindContactsJob::class);
    }

    public function test_folder_tools(): void
    {
        $created = $this->toolDocument($this->callTool($this->user, CreateFolderTool::class, ['name' => 'Дом', 'icon' => '🏠']));
        $folder = Folder::query()->findOrFail($this->documentId($created));
        $this->assertSame([$this->user->id, 'Дом'], [$folder->user_id, $folder->name]);

        $this->callTool($this->user, UpdateFolderTool::class, ['folder_id' => $folder->id, 'name' => 'Дача'])->assertOk();
        $this->assertSame('Дача', $folder->refresh()->name);

        $list = ShoppingList::factory()->for($this->user)->for($folder)->create();
        $this->callTool($this->user, DeleteFolderTool::class, ['folder_id' => $folder->id])->assertOk();
        $this->assertModelMissing($folder);
        $this->assertNull($list->refresh()->folder_id);
    }

    public function test_shopping_list_tools(): void
    {
        Mail::fake();
        $folder = Folder::factory()->for($this->user)->create();

        $inFolder = $this->toolDocument($this->callTool($this->user, CreateShoppingListTool::class, ['folder_id' => $folder->id, 'name' => 'Продукты']));
        $this->assertSame($folder->id, data_get($inFolder, 'data.attributes.folder_id'));

        $withoutFolder = $this->toolDocument($this->callTool($this->user, CreateShoppingListTool::class, ['name' => 'Разное']));
        $this->assertNull(data_get($withoutFolder, 'data.attributes.folder_id'));

        $list = ShoppingList::query()->findOrFail($this->documentId($inFolder));
        $this->callTool($this->user, UpdateShoppingListTool::class, ['list_id' => $list->id, 'name' => 'Еда', 'is_public' => true])->assertOk();
        $list->refresh();
        $this->assertSame(['Еда', true], [$list->name, $list->is_public]);

        $this->callTool($this->user, SendShoppingListEmailTool::class, ['list_id' => $list->id, 'email' => 'me@example.com'])->assertOk();

        $item = ShoppingItem::factory()->for($this->user)->for($list)->create();
        $this->callTool($this->user, DeleteShoppingListTool::class, ['list_id' => $list->id])->assertOk();
        $this->assertModelMissing($list);
        $this->assertModelMissing($item);
    }

    public function test_shopping_item_tools(): void
    {
        $list = ShoppingList::factory()->for($this->user)->create();

        $created = $this->toolDocument($this->callTool($this->user, CreateShoppingItemTool::class, ['shopping_list_id' => $list->id, 'name' => 'Молоко']));
        $this->assertSame(1, data_get($created, 'data.attributes.quantity'));
        $item = ShoppingItem::query()->findOrFail($this->documentId($created));

        $this->callTool($this->user, UpdateShoppingItemTool::class, ['item_id' => $item->id, 'quantity' => 3, 'is_done' => true])->assertOk();
        $item->refresh();
        $this->assertSame([3, true], [$item->quantity, $item->is_done]);

        $this->callTool($this->user, UncrossAllItemsTool::class, ['list_id' => $list->id])->assertOk();
        $this->assertFalse($item->refresh()->is_done);

        $this->callTool($this->user, DeleteShoppingItemTool::class, ['item_id' => $item->id])->assertOk();
        $this->assertModelMissing($item);

        ShoppingItem::factory()->count(2)->for($this->user)->for($list)->create();
        $this->callTool($this->user, DeleteAllItemsTool::class, ['list_id' => $list->id])->assertOk();
        $this->assertSame(0, $list->items()->count());
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function documentId(array $document): int
    {
        $id = data_get($document, 'data.id');
        $this->assertIsString($id);

        return (int) $id;
    }

    /**
     * @param  array<string, string>  $attributes
     */
    private function job(array $attributes = []): Job
    {
        return Job::factory()->for($this->user)->for($this->status, 'status')->for($this->category, 'category')->create($attributes);
    }
}
