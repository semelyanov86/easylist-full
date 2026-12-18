<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Http\Responses\Api\V1\ShoppingListResponses;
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

#[Name('show-shopping-list')]
#[Title('Список покупок')]
#[Description('Показать список покупок по ID')]
#[IsReadOnly]
#[IsIdempotent]
final class ShowShoppingListTool extends EasyListTool
{
    public function __construct(private readonly ShoppingListResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'list_id' => $schema->integer()->description('ID списка (см. list-shopping-lists)')->required(),
            'include' => $schema->string()->description('Допустимые значения через запятую: folder, items'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $list = $this->findOwned(ShoppingList::class, $request, 'list_id', $user);

        return $this->responses->detail($this->queryRequest($user, $this->arguments($request, 'list_id')), $list);
    }
}
