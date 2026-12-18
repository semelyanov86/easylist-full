<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingItem\DeleteShoppingItemAction;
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

#[Name('delete-shopping-item')]
#[Title('Удалить позицию')]
#[Description('Удалить позицию покупки')]
#[IsDestructive]
#[IsIdempotent]
final class DeleteShoppingItemTool extends EasyListTool
{
    public function __construct(private readonly DeleteShoppingItemAction $deleteItem) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->description('ID позиции')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $this->deleteItem->execute($this->findOwned(ShoppingItem::class, $request, 'item_id', $user));

        return $this->jsonApiNoContent();
    }
}
