<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Actions\Job\UpdateJobWithSkillsAction;
use App\Http\Requests\Api\V1\UpdateJobRequest;
use App\Http\Responses\Api\V1\JobResponses;
use App\Mcp\Concerns\JobArguments;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update-job')]
#[Title('Изменить вакансию')]
#[Description('Частично обновить вакансию: меняются только переданные поля, остальные (включая навыки) остаются как есть. skill_ids или skills заменяют весь набор навыков вакансии')]
#[IsDestructive(false)]
#[IsIdempotent]
final class UpdateJobTool extends EasyListTool
{
    use JobArguments;

    public function __construct(
        private readonly UpdateJobWithSkillsAction $updateJob,
        private readonly JobResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
            ...$this->jobWriteSchema($schema, creating: false),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);

        // PATCH, как в REST: меняются только переданные поля.
        $jobRequest = $this->validatedRequest(UpdateJobRequest::class, $user, $this->arguments($request, 'job_id'), 'PATCH');

        $this->updateJob->execute($user, $job, $jobRequest->jobAttributes(), $jobRequest->skillsInput());

        return $this->responses->written($jobRequest, $job);
    }
}
