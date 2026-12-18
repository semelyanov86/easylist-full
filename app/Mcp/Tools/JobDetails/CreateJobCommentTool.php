<?php

declare(strict_types=1);

namespace App\Mcp\Tools\JobDetails;

use App\Actions\JobComment\CreateJobCommentAction;
use App\Data\JobCommentData;
use App\Http\Requests\StoreJobCommentRequest;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-job-comment')]
#[Title('Добавить комментарий')]
#[Description('Добавить комментарий к вакансии')]
#[IsDestructive(false)]
final class CreateJobCommentTool extends EasyListTool
{
    public function __construct(private readonly CreateJobCommentAction $createComment) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
            'body' => $schema->string()->description('Текст комментария (макс. 5000 символов)')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);
        $commentRequest = $this->validatedRequest(StoreJobCommentRequest::class, $user, $this->arguments($request, 'job_id'));

        /** @var array{body: string} $data */
        $data = $commentRequest->validated();
        $comment = $this->createComment->execute($user, $job, $data);

        return $this->jsonApiCreated(
            new JobCommentResource(JobCommentData::fromModel($comment->setRelation('user', $user)))->toArray($commentRequest),
        );
    }
}
