<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Http\Responses\Api\V1\ShoppingItemResponses;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-shopping-list-items')]
#[Title('Позиции списка')]
#[Description('Получить позиции из определённого списка покупок')]
#[IsReadOnly]
#[IsIdempotent]
final class ListShoppingListItemsTool extends EasyListTool
{
    public function __construct(private readonly ShoppingItemResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'list_id' => $schema->integer()->description('ID списка покупок')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $list = $this->findOwned(ShoppingList::class, $request, 'list_id', $user);

        return $this->responses->fromList($this->queryRequest($user), $list);
    }
}
