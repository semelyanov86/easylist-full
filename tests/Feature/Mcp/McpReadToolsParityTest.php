<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Mcp\Tools\Account\GetMeTool;
use App\Mcp\Tools\Catalog\ListCategoryJobsTool;
use App\Mcp\Tools\Catalog\ListJobCategoriesTool;
use App\Mcp\Tools\Catalog\ListJobStatusesTool;
use App\Mcp\Tools\Catalog\ListSkillsTool;
use App\Mcp\Tools\Catalog\ShowJobCategoryTool;
use App\Mcp\Tools\Insights\GetStatisticsTool;
use App\Mcp\Tools\Insights\ListPendingTasksTool;
use App\Mcp\Tools\JobDetails\ListJobCommentsTool;
use App\Mcp\Tools\JobDetails\ListJobContactsTool;
use App\Mcp\Tools\JobDetails\ListJobDocumentsTool;
use App\Mcp\Tools\Jobs\ListJobsTool;
use App\Mcp\Tools\Jobs\ShowJobTool;
use App\Mcp\Tools\Shopping\ListFolderShoppingListsTool;
use App\Mcp\Tools\Shopping\ListFoldersTool;
use App\Mcp\Tools\Shopping\ListShoppingItemsTool;
use App\Mcp\Tools\Shopping\ListShoppingListItemsTool;
use App\Mcp\Tools\Shopping\ListShoppingListsTool;
use App\Mcp\Tools\Shopping\ShowFolderTool;
use App\Mcp\Tools\Shopping\ShowShoppingItemTool;
use App\Mcp\Tools\Shopping\ShowShoppingListTool;
use App\Models\Contact;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobComment;
use App\Models\JobDocument;
use App\Models\JobStatus;
use App\Models\JobTask;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Tool;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractsWithMcpTools;
use Tests\TestCase;

/**
 * Read-инструменты отдают тот же JSON:API-документ, что и REST API (кроме ссылок пагинации).
 */
final class McpReadToolsParityTest extends TestCase
{
    use InteractsWithMcpTools;
    use RefreshDatabase;

    /**
     * @return iterable<string, array{class-string<Tool>, array<string, int|string|bool|list<string>>, string}>
     */
    public static function readTools(): iterable
    {
        yield 'get-me' => [GetMeTool::class, [], '/api/v1/me'];
        yield 'list-jobs' => [ListJobsTool::class, [], '/api/v1/jobs'];
        yield 'list-jobs с фильтрами' => [
            ListJobsTool::class,
            ['filter_is_favorite' => true, 'filter_skill_ids' => ['{skill}'], 'sort' => 'title', 'include' => 'contacts,comments', 'page_size' => 1],
            '/api/v1/jobs?filter[is_favorite]=true&filter[skill_ids][]={skill}&sort=title&include=contacts,comments&page[size]=1',
        ];
        yield 'list-jobs не избранные' => [ListJobsTool::class, ['filter_is_favorite' => false], '/api/v1/jobs?filter[is_favorite]=false'];
        yield 'show-job' => [ShowJobTool::class, ['job_id' => '{job}', 'include' => 'contacts,comments,documents,tasks'], '/api/v1/jobs/{job}?include=contacts,comments,documents,tasks'];
        yield 'list-job-categories' => [ListJobCategoriesTool::class, [], '/api/v1/job-categories'];
        yield 'show-job-category' => [ShowJobCategoryTool::class, ['job_category_id' => '{category}'], '/api/v1/job-categories/{category}'];
        yield 'list-category-jobs' => [ListCategoryJobsTool::class, ['job_category_id' => '{category}', 'sort' => '-salary'], '/api/v1/job-categories/{category}/jobs?sort=-salary'];
        yield 'list-job-statuses' => [ListJobStatusesTool::class, ['filter_job_category_id' => '{category}'], '/api/v1/job-statuses?filter[job_category_id]={category}'];
        yield 'list-skills' => [ListSkillsTool::class, ['filter_search' => 'Ph', 'sort' => '-title'], '/api/v1/skills?filter[search]=Ph&sort=-title'];
        yield 'list-job-comments' => [ListJobCommentsTool::class, ['job_id' => '{job}'], '/api/v1/jobs/{job}/comments'];
        yield 'list-job-documents' => [ListJobDocumentsTool::class, ['job_id' => '{job}'], '/api/v1/jobs/{job}/documents'];
        yield 'list-job-contacts' => [ListJobContactsTool::class, ['job_id' => '{job}'], '/api/v1/jobs/{job}/contacts'];
        yield 'list-pending-tasks' => [ListPendingTasksTool::class, [], '/api/v1/tasks/pending'];
        yield 'get-statistics' => [GetStatisticsTool::class, ['funnel_category_id' => '{category}'], '/api/v1/statistics?funnel_category_id={category}'];
        yield 'list-folders' => [ListFoldersTool::class, ['include' => 'lists'], '/api/v1/folders?include=lists'];
        yield 'show-folder' => [ShowFolderTool::class, ['folder_id' => '{folder}', 'include' => 'lists'], '/api/v1/folders/{folder}?include=lists'];
        yield 'list-shopping-lists' => [ListShoppingListsTool::class, ['include' => 'folder,items'], '/api/v1/lists?include=folder,items'];
        yield 'show-shopping-list' => [ShowShoppingListTool::class, ['list_id' => '{list}', 'include' => 'folder,items'], '/api/v1/lists/{list}?include=folder,items'];
        yield 'list-folder-shopping-lists' => [ListFolderShoppingListsTool::class, ['folder_id' => '{folder}'], '/api/v1/folders/{folder}/lists'];
        yield 'list-shopping-items' => [ListShoppingItemsTool::class, [], '/api/v1/items'];
        yield 'show-shopping-item' => [ShowShoppingItemTool::class, ['item_id' => '{item}', 'include' => 'list'], '/api/v1/items/{item}?include=list'];
        yield 'list-shopping-list-items' => [ListShoppingListItemsTool::class, ['list_id' => '{list}'], '/api/v1/lists/{list}/items'];
    }

    /**
     * @param  class-string<Tool>  $tool
     * @param  array<string, int|string|bool|list<int|string>>  $arguments
     */
    #[DataProvider('readTools')]
    public function test_read_tool_returns_the_rest_document(string $tool, array $arguments, string $restUri): void
    {
        [$user, $ids] = $this->seedAccount();

        $resolve = static fn (string $value): string => strtr($value, $ids);
        $arguments = array_map(
            static fn (int|string|bool|array $value): int|string|bool|array => match (true) {
                is_array($value) => array_map(static fn (int|string $item): int => (int) $resolve((string) $item), $value),
                is_string($value) && str_starts_with($value, '{') => (int) $resolve($value),
                default => $value,
            },
            $arguments,
        );

        $toolDocument = $this->toolDocument($this->callTool($user, $tool, $arguments));

        Sanctum::actingAs($user);
        $restDocument = $this->getJson($resolve($restUri))->assertOk()->json();
        $this->assertIsArray($restDocument);
        unset($restDocument['links']);

        $this->assertNotEmpty($toolDocument['data']);
        $this->assertSame($restDocument, $toolDocument);
    }

    /**
     * Аккаунт со всеми видами данных и ещё один пользователь, чьи данные не должны попасть в ответы.
     *
     * @return array{User, array<string, string>}
     */
    private function seedAccount(): array
    {
        $user = User::factory()->create();
        $status = JobStatus::factory()->for($user)->create();
        $category = JobCategory::factory()->for($user)->create();
        $skills = [
            Skill::factory()->for($user)->create(['title' => 'PHP']),
            Skill::factory()->for($user)->create(['title' => 'Python']),
        ];

        $job = Job::factory()->for($user)->for($status, 'status')->for($category, 'category')->favorite()->create(['salary' => 1000]);
        $job->skills()->attach(array_map(static fn (Skill $skill): int => $skill->id, $skills));
        Job::factory()->for($user)->for($status, 'status')->for($category, 'category')->create(['salary' => 2000]);

        Contact::factory()->for($job)->for($user)->create();
        JobComment::factory()->for($job)->for($user)->create();
        JobDocument::factory()->for($job)->for($user)->create();
        JobTask::factory()->for($job)->for($user)->create();

        $folder = Folder::factory()->for($user)->create();
        $list = ShoppingList::factory()->for($user)->for($folder)->create();
        $item = ShoppingItem::factory()->for($user)->for($list)->create();

        Job::factory()->create();
        ShoppingItem::factory()->create();

        return [$user, [
            '{job}' => (string) $job->id,
            '{category}' => (string) $category->id,
            '{skill}' => (string) $skills[0]->id,
            '{folder}' => (string) $folder->id,
            '{list}' => (string) $list->id,
            '{item}' => (string) $item->id,
        ]];
    }
}
