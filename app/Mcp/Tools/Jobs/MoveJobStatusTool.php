<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Actions\Job\MoveJobToStatusAction;
use App\Http\Requests\MoveJobRequest;
use App\Http\Responses\Api\V1\JobResponses;
use App\Mcp\Tools\EasyListTool;
use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('move-job-status')]
#[Title('Сменить статус вакансии')]
#[Description('Переместить вакансию в другой статус')]
#[IsDestructive(false)]
final class MoveJobStatusTool extends EasyListTool
{
    public function __construct(
        private readonly MoveJobToStatusAction $moveJob,
        private readonly JobResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
            'status_id' => $schema->integer()->description('ID нового статуса (см. list-job-statuses)')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);
        $moveRequest = $this->validatedRequest(MoveJobRequest::class, $user, $this->arguments($request, 'job_id'), 'PATCH');

        $this->moveJob->execute($user, $job, $moveRequest->statusId());

        return $this->responses->written($moveRequest, $job);
    }
}
