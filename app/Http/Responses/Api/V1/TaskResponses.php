<?php

declare(strict_types=1);

namespace App\Http\Responses\Api\V1;

use App\Actions\JobTask\GetPendingTasksQuery;
use App\Data\JobTaskData;
use App\Http\Resources\Api\V1\JobTaskResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\JobTask;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON:API-ответ с незавершёнными задачами — общий для REST API и MCP-инструментов.
 */
final readonly class TaskResponses
{
    use JsonApiResponses;

    public function __construct(private GetPendingTasksQuery $getPendingTasks) {}

    /**
     * Незавершённые задачи; в included — их вакансии (title, company_name) без повторов.
     */
    public function pending(Request $request, User $user): JsonResponse
    {
        $tasks = $this->getPendingTasks->execute($user);

        /** @var list<array<string, mixed>> $data */
        $data = $tasks->map(function (JobTask $task) use ($request): array {
            $resource = new JobTaskResource(JobTaskData::fromModel($task))->toArray($request);
            $resource['relationships'] = [
                'job' => [
                    'data' => [
                        'type' => 'jobs',
                        'id' => (string) $task->job_id,
                    ],
                ],
            ];

            return $resource;
        })->values()->all();

        $included = [];
        $seen = [];
        foreach ($tasks as $task) {
            $key = "jobs-{$task->job_id}";
            if (! isset($seen[$key]) && $task->relationLoaded('job') && $task->job !== null) {
                $seen[$key] = true;
                $included[] = [
                    'type' => 'jobs',
                    'id' => (string) $task->job->id,
                    'attributes' => [
                        'title' => $task->job->title,
                        'company_name' => $task->job->company_name,
                    ],
                ];
            }
        }

        return $this->jsonApiList($data, $included);
    }
}
