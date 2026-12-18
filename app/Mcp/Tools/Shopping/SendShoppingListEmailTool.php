<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingList\SendShoppingListEmailAction;
use App\Http\Requests\SendListEmailRequest;
use App\Models\ShoppingList;
use App\Mcp\Tools\EasyListTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('send-shopping-list-email')]
#[Title('Отправить список по email')]
#[Description('Отправить список покупок по email')]
#[IsDestructive(false)]
#[IsOpenWorld]
final class SendShoppingListEmailTool extends EasyListTool
{
    public function __construct(private readonly SendShoppingListEmailAction $sendEmail) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'list_id' => $schema->integer()->description('ID списка')->required(),
            'email' => $schema->string()->description('Email получателя')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $list = $this->findOwned(ShoppingList::class, $request, 'list_id', $user);
        $emailRequest = $this->validatedRequest(SendListEmailRequest::class, $user, $this->jsonApiBody('emails', $this->arguments($request, 'list_id')));

        /** @var array{email: string} $attributes */
        $attributes = $emailRequest->validatedAttributes();

        $this->sendEmail->execute($list, $attributes['email']);

        return $this->jsonApiNoContent();
    }
}
