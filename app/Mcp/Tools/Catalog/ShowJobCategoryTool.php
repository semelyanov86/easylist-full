<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Catalog;

use App\Data\JobCategoryData;
use App\Http\Resources\Api\V1\JobCategoryResource;
use App\Mcp\Tools\EasyListTool;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('show-job-category')]
#[Title('Категория вакансий')]
#[Description('Получить категорию вакансий по ID')]
#[IsReadOnly]
#[IsIdempotent]
final class ShowJobCategoryTool extends EasyListTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_category_id' => $schema->integer()->description('ID категории')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $category = $this->findOwned(JobCategory::class, $request, 'job_category_id', $user);

        return $this->jsonApiSingle(new JobCategoryResource(JobCategoryData::from($category))->toArray($this->queryRequest($user)));
    }
}
