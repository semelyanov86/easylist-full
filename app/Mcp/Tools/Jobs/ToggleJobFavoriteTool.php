<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Jobs;

use App\Actions\Job\ToggleFavoriteAction;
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

#[Name('toggle-job-favorite')]
#[Title('Переключить избранное')]
#[Description('Переключить статус избранного у вакансии')]
#[IsDestructive(false)]
final class ToggleJobFavoriteTool extends EasyListTool
{
    public function __construct(
        private readonly ToggleFavoriteAction $toggleFavorite,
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

        $this->toggleFavorite->execute($job);

        return $this->responses->written($this->queryRequest($user), $job);
    }
}
