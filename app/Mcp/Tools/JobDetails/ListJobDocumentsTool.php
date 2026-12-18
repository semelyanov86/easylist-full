<?php

declare(strict_types=1);

namespace App\Mcp\Tools\JobDetails;

use App\Actions\JobDocument\GetJobDocumentsAction;
use App\Data\JobDocumentData;
use App\Http\Resources\Api\V1\JobDocumentResource;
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

#[Name('list-job-documents')]
#[Title('Документы вакансии')]
#[Description('Получить документы вакансии')]
#[IsReadOnly]
#[IsIdempotent]
final class ListJobDocumentsTool extends EasyListTool
{
    public function __construct(private readonly GetJobDocumentsAction $getDocuments) {}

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
            $this->getDocuments->execute($job),
            static fn (JobDocumentData $document): JobDocumentResource => new JobDocumentResource($document),
        );
    }
}
