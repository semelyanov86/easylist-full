<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Catalog;

use App\Http\Requests\Api\V1\ListJobsRequest;
use App\Http\Responses\Api\V1\JobResponses;
use App\Mcp\Concerns\JobArguments;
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

#[Name('list-category-jobs')]
#[Title('Вакансии категории')]
#[Description('Получить вакансии из определённой категории: те же фильтры и сортировка, что у list-jobs')]
#[IsReadOnly]
#[IsIdempotent]
final class ListCategoryJobsTool extends EasyListTool
{
    use JobArguments;

    public function __construct(private readonly JobResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_category_id' => $schema->integer()->description('ID категории')->required(),
            ...$this->jobListSchema($schema),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $category = $this->findOwned(JobCategory::class, $request, 'job_category_id', $user);
        $query = $this->jobListQuery($this->arguments($request, 'job_category_id'));

        return $this->responses->page($this->validatedRequest(ListJobsRequest::class, $user, $query, 'GET'), $user, $category);
    }
}
