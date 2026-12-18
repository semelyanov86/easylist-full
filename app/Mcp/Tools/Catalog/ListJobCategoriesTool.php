<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Catalog;

use App\Actions\JobCategory\GetJobCategoriesWithJobCountsAction;
use App\Data\JobCategoryData;
use App\Http\Resources\Api\V1\JobCategoryResource;
use App\Mcp\Tools\EasyListTool;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-job-categories')]
#[Title('Категории вакансий')]
#[Description('Получить все категории вакансий пользователя с числом вакансий (jobs_count)')]
#[IsReadOnly]
#[IsIdempotent]
final class ListJobCategoriesTool extends EasyListTool
{
    public function __construct(private readonly GetJobCategoriesWithJobCountsAction $getCategories) {}

    protected function run(Request $request, User $user): JsonResponse
    {
        return $this->resourceList(
            $user,
            $this->getCategories->execute($user),
            static fn (JobCategoryData $category): JobCategoryResource => new JobCategoryResource($category),
        );
    }
}
