<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingList\DeleteShoppingListAction;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('delete-shopping-list')]
#[Title('Удалить список покупок')]
#[Description('Удалить список покупок (каскадно удаляет позиции)')]
#[IsDestructive]
#[IsIdempotent]
final class DeleteShoppingListTool extends EasyListTool
{
    public function __construct(private readonly DeleteShoppingListAction $deleteList) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'list_id' => $schema->integer()->description('ID списка')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $this->deleteList->execute($this->findOwned(ShoppingList::class, $request, 'list_id', $user));

        return $this->jsonApiNoContent();
    }
}
