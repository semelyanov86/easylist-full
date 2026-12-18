<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Http\Requests\Api\V1\ListJobsRequest;
use App\Http\Responses\Api\V1\JobResponses;
use App\Mcp\Concerns\JobArguments;
use App\Mcp\Tools\EasyListTool;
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

#[Name('list-jobs')]
#[Title('Список вакансий')]
#[Description('Список вакансий с фильтрацией, сортировкой и пагинацией')]
#[IsReadOnly]
#[IsIdempotent]
final class ListJobsTool extends EasyListTool
{
    use JobArguments;

    public function __construct(private readonly JobResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->jobListSchema($schema),
            'filter_job_category_id' => $schema->integer()->description('ID категории (см. list-job-categories)'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $listRequest = $this->validatedRequest(ListJobsRequest::class, $user, $this->jobListQuery($this->arguments($request)), 'GET');

        return $this->responses->page($listRequest, $user);
    }
}
