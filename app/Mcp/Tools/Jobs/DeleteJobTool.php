<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Actions\Job\DeleteJobAction;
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

#[Name('delete-job')]
#[Title('Удалить вакансию')]
#[Description('Удалить вакансию (soft delete)')]
#[IsDestructive]
#[IsIdempotent]
final class DeleteJobTool extends EasyListTool
{
    public function __construct(private readonly DeleteJobAction $deleteJob) {}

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
        $this->deleteJob->execute($this->findOwned(Job::class, $request, 'job_id', $user));

        return $this->jsonApiNoContent();
    }
}
