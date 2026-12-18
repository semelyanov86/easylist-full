<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\Account\GetMeTool;
use App\Mcp\Tools\Catalog\CreateSkillTool;
use App\Mcp\Tools\Catalog\ListCategoryJobsTool;
use App\Mcp\Tools\Catalog\ListJobCategoriesTool;
use App\Mcp\Tools\Catalog\ListJobStatusesTool;
use App\Mcp\Tools\Catalog\ListSkillsTool;
use App\Mcp\Tools\Catalog\ShowJobCategoryTool;
use App\Mcp\Tools\Insights\AnalyzeCompanyTool;
use App\Mcp\Tools\Insights\FindContactsTool;
use App\Mcp\Tools\Insights\GetStatisticsTool;
use App\Mcp\Tools\Insights\ListPendingTasksTool;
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
use App\Mcp\Tools\Shopping\ListShoppingItemsTool;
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
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\Tool;

/**
 * MCP-сервер EasyList (/mcp): те же данные и проверки, что у REST API /api/v1, вход через OAuth.
 */
#[Name('EasyList')]
#[Version('2.0.0')]
#[Instructions(<<<'MD'
    EasyList — личный помощник для поиска работы (вакансии со статусами, категориями, навыками, комментариями,
    документами, контактами и задачами) и для списков покупок (папки, списки, позиции).

    - ID берите из list-* инструментов: статусы — list-job-statuses, категории — list-job-categories,
      навыки — list-skills, папки — list-folders, списки — list-shopping-lists.
    - Ответы в формате JSON:API: поля объекта лежат в data.attributes, связанные объекты — в included.
    - Списки вакансий постраничные: номер и размер страницы задаются page_number и page_size, итог — в meta.
    - analyze-company и find-contacts только ставят ИИ-задачу в очередь (нужен Premium); результат появится
      через несколько минут в show-job (include=company-info) и list-job-contacts.
    MD)]
final class EasyListServer extends Server
{
    /**
     * Все 45 инструментов на одной странице tools/list (по умолчанию laravel/mcp отдаёт по 15).
     */
    public int $defaultPaginationLength = 50;

    /**
     * @var array<int, class-string<Tool>>
     */
    protected array $tools = [
        GetMeTool::class,
        ListJobsTool::class,
        CreateJobTool::class,
        ShowJobTool::class,
        UpdateJobTool::class,
        DeleteJobTool::class,
        MoveJobStatusTool::class,
        ToggleJobFavoriteTool::class,
        ShareJobTool::class,
        ListJobCategoriesTool::class,
        ShowJobCategoryTool::class,
        ListCategoryJobsTool::class,
        ListJobStatusesTool::class,
        ListSkillsTool::class,
        CreateSkillTool::class,
        ListJobCommentsTool::class,
        CreateJobCommentTool::class,
        ListJobDocumentsTool::class,
        ListJobContactsTool::class,
        CreateJobContactTool::class,
        DeleteJobContactTool::class,
        ListPendingTasksTool::class,
        GetStatisticsTool::class,
        AnalyzeCompanyTool::class,
        FindContactsTool::class,
        ListFoldersTool::class,
        CreateFolderTool::class,
        ShowFolderTool::class,
        UpdateFolderTool::class,
        DeleteFolderTool::class,
        ListShoppingListsTool::class,
        CreateShoppingListTool::class,
        ShowShoppingListTool::class,
        UpdateShoppingListTool::class,
        DeleteShoppingListTool::class,
        ListFolderShoppingListsTool::class,
        SendShoppingListEmailTool::class,
        ListShoppingItemsTool::class,
        CreateShoppingItemTool::class,
        ShowShoppingItemTool::class,
        UpdateShoppingItemTool::class,
        DeleteShoppingItemTool::class,
        ListShoppingListItemsTool::class,
        DeleteAllItemsTool::class,
        UncrossAllItemsTool::class,
    ];
}
