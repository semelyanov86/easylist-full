<?php

declare(strict_types=1);

namespace App\Mcp\Tools\JobDetails;

use App\Actions\Contact\CreateContactAction;
use App\Data\ContactData;
use App\Http\Requests\StoreContactRequest;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-job-contact')]
#[Title('Добавить контакт')]
#[Description('Добавить контакт к вакансии')]
#[IsDestructive(false)]
final class CreateJobContactTool extends EasyListTool
{
    public function __construct(private readonly CreateContactAction $createContact) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
            'first_name' => $schema->string()->description('Имя')->required(),
            'last_name' => $schema->string()->description('Фамилия')->required(),
            'position' => $schema->string()->description('Должность'),
            'city' => $schema->string()->description('Город'),
            'email' => $schema->string()->description('Email'),
            'phone' => $schema->string()->description('Телефон'),
            'description' => $schema->string()->description('Описание'),
            'linkedin_url' => $schema->string()->description('LinkedIn URL'),
            'facebook_url' => $schema->string()->description('Facebook URL'),
            'whatsapp_url' => $schema->string()->description('WhatsApp URL'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $job = $this->findOwned(Job::class, $request, 'job_id', $user);
        $contactRequest = $this->validatedRequest(StoreContactRequest::class, $user, $this->arguments($request, 'job_id'));

        /** @var array{first_name: string, last_name: string, position?: ?string, city?: ?string, email?: ?string, phone?: ?string, description?: ?string, linkedin_url?: ?string, facebook_url?: ?string, whatsapp_url?: ?string} $data */
        $data = $contactRequest->validated();
        $contact = $this->createContact->execute($user, $job, $data);

        return $this->jsonApiCreated(new ContactResource(ContactData::from($contact))->toArray($contactRequest));
    }
}
