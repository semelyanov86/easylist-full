<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Actions\Job\CreateJobWithSkillsAction;
use App\Http\Requests\Api\V1\StoreJobRequest;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-job')]
#[Title('Создать вакансию')]
#[Description('Создать новую вакансию. Навыки можно передать названиями (skills) — недостающие будут созданы')]
#[IsDestructive(false)]
final class CreateJobTool extends EasyListTool
{
    use JobArguments;

    public function __construct(
        private readonly CreateJobWithSkillsAction $createJob,
        private readonly JobResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->jobWriteSchema($schema, creating: true);
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $jobRequest = $this->validatedRequest(StoreJobRequest::class, $user, $this->arguments($request));

        $job = $this->createJob->execute($user, $jobRequest->jobAttributes(), $jobRequest->skillsInput());

        return $this->responses->written($jobRequest, $job, 201);
    }
}
