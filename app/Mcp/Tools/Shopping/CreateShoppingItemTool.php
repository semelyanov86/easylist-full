<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingItem\CreateShoppingItemAction;
use App\Http\Requests\StoreShoppingItemRequest;
use App\Http\Responses\Api\V1\ShoppingItemResponses;
use App\Mcp\Concerns\ShoppingItemArguments;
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

#[Name('create-shopping-item')]
#[Title('Добавить позицию')]
#[Description('Создать позицию в списке покупок')]
#[IsDestructive(false)]
final class CreateShoppingItemTool extends EasyListTool
{
    use ShoppingItemArguments;

    public function __construct(
        private readonly CreateShoppingItemAction $createItem,
        private readonly ShoppingItemResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return $this->shoppingItemSchema($schema, creating: true);
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $itemRequest = $this->validatedRequest(StoreShoppingItemRequest::class, $user, $this->jsonApiBody('items', $this->arguments($request)));

        /** @var array{shopping_list_id: int, name: string, description?: string|null, quantity?: int, quantity_type?: string|null, price?: int|null, is_starred?: bool, is_done?: bool} $attributes */
        $attributes = $itemRequest->validatedAttributes();

        return $this->responses->written($itemRequest, $this->createItem->execute($user, $attributes), 201);
    }
}
