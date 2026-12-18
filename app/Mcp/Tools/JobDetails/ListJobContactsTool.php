<?php

declare(strict_types=1);

namespace App\Mcp\Tools\JobDetails;

use App\Actions\Contact\GetContactsAction;
use App\Data\ContactData;
use App\Http\Resources\Api\V1\ContactResource;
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

#[Name('list-job-contacts')]
#[Title('Контакты вакансии')]
#[Description('Получить контакты вакансии')]
#[IsReadOnly]
#[IsIdempotent]
final class ListJobContactsTool extends EasyListTool
{
    public function __construct(private readonly GetContactsAction $getContacts) {}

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
            $this->getContacts->execute($job),
            static fn (ContactData $contact): ContactResource => new ContactResource($contact),
        );
    }
}
