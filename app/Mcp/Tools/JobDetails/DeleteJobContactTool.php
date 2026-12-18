<?php

declare(strict_types=1);

namespace App\Mcp\Tools\JobDetails;

use App\Actions\Contact\DeleteContactAction;
use App\Mcp\Tools\EasyListTool;
use App\Models\Contact;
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

#[Name('delete-job-contact')]
#[Title('Удалить контакт')]
#[Description('Удалить контакт вакансии')]
#[IsDestructive]
#[IsIdempotent]
final class DeleteJobContactTool extends EasyListTool
{
    public function __construct(private readonly DeleteContactAction $deleteContact) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
            'contact_id' => $schema->integer()->description('ID контакта (см. list-job-contacts)')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);
        $contact = $this->findModel(Contact::class, $request, 'contact_id');

        // Как в REST: контакт другой вакансии считается ненайденным.
        abort_if($contact->job_id !== $job->id, 404);

        $this->deleteContact->execute($contact);

        return $this->jsonApiNoContent();
    }
}
