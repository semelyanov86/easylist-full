<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('show-job')]
#[Title('Вакансия')]
#[Description('Детальный просмотр вакансии по ID. Статус, категория и навыки возвращаются всегда')]
#[IsReadOnly]
#[IsIdempotent]
final class ShowJobTool extends EasyListTool
{
    use JobArguments;

    public function __construct(private readonly JobResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
            'include' => $schema->string()->description($this->includeDescription()),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);

        return $this->responses->detail($this->queryRequest($user, $this->arguments($request, 'job_id')), $job);
    }
}
