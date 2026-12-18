<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingItem\UpdateShoppingItemAction;
use App\Http\Requests\UpdateShoppingItemRequest;
use App\Http\Responses\Api\V1\ShoppingItemResponses;
use App\Mcp\Concerns\ShoppingItemArguments;
use App\Models\ShoppingItem;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update-shopping-item')]
#[Title('Изменить позицию')]
#[Description('Обновить позицию покупки')]
#[IsDestructive(false)]
#[IsIdempotent]
final class UpdateShoppingItemTool extends EasyListTool
{
    use ShoppingItemArguments;

    public function __construct(
        private readonly UpdateShoppingItemAction $updateItem,
        private readonly ShoppingItemResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->description('ID позиции')->required(),
            ...$this->shoppingItemSchema($schema, creating: false),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $item = $this->findOwned(ShoppingItem::class, $request, 'item_id', $user);
        $body = $this->jsonApiBody('items', $this->arguments($request, 'item_id'), $item);
        $itemRequest = $this->validatedRequest(UpdateShoppingItemRequest::class, $user, $body, 'PATCH');

        /** @var array{name?: string, description?: string|null, quantity?: int, quantity_type?: string|null, price?: int|null, is_starred?: bool, is_done?: bool, order_column?: int} $attributes */
        $attributes = $itemRequest->validatedAttributes();

        $this->updateItem->execute($item, $attributes);

        return $this->responses->written($itemRequest, $item);
    }
}
