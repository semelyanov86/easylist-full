<?php

declare(strict_types=1);

namespace App\Mcp\Tools\JobDetails;

use App\Actions\JobComment\GetJobCommentsAction;
use App\Data\JobCommentData;
use App\Http\Resources\Api\V1\JobCommentResource;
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

#[Name('list-job-comments')]
#[Title('Комментарии вакансии')]
#[Description('Получить комментарии вакансии')]
#[IsReadOnly]
#[IsIdempotent]
final class ListJobCommentsTool extends EasyListTool
{
    public function __construct(private readonly GetJobCommentsAction $getComments) {}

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

        return $this->resourceList(
            $user,
            $this->getComments->execute($job),
            static fn (JobCommentData $comment): JobCommentResource => new JobCommentResource($comment),
        );
    }
}
