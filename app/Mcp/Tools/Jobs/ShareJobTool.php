<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Actions\Job\ShareJobAction;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('share-job')]
#[Title('Поделиться вакансией')]
#[Description('Сгенерировать публичную ссылку на вакансию')]
#[IsDestructive(false)]
#[IsIdempotent]
final class ShareJobTool extends EasyListTool
{
    public function __construct(
        private readonly ShareJobAction $shareJob,
        private readonly JobResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);

        return $this->responses->shared($job, $this->shareJob->execute($job));
    }
}
