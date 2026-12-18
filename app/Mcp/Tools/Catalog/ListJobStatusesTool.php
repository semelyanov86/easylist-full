<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Catalog;

use App\Actions\JobStatus\GetJobStatusesWithJobCountsAction;
use App\Data\JobStatusData;
use App\Http\Requests\Api\V1\ListJobStatusesRequest;
use App\Http\Resources\Api\V1\JobStatusResource;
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

#[Name('list-job-statuses')]
#[Title('Статусы вакансий')]
#[Description('Получить все статусы вакансий пользователя в его порядке, с числом вакансий (jobs_count) в каждом')]
#[IsReadOnly]
#[IsIdempotent]
final class ListJobStatusesTool extends EasyListTool
{
    public function __construct(private readonly GetJobStatusesWithJobCountsAction $getStatuses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'filter_job_category_id' => $schema->integer()->description('Считать jobs_count только по этой категории; список статусов не сокращается'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $arguments = $this->arguments($request);
        $query = isset($arguments['filter_job_category_id']) ? ['filter' => ['job_category_id' => $arguments['filter_job_category_id']]] : [];
        $statusesRequest = $this->validatedRequest(ListJobStatusesRequest::class, $user, $query, 'GET');

        return $this->resourceList(
            $user,
            $this->getStatuses->execute($user, $statusesRequest->jobCategoryId()),
            static fn (JobStatusData $status): JobStatusResource => new JobStatusResource($status),
        );
    }
}
