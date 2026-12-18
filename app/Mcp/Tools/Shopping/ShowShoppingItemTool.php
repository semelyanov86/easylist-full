<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Http\Responses\Api\V1\ShoppingItemResponses;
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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('show-shopping-item')]
#[Title('Позиция покупки')]
#[Description('Показать позицию покупки по ID')]
#[IsReadOnly]
#[IsIdempotent]
final class ShowShoppingItemTool extends EasyListTool
{
    public function __construct(private readonly ShoppingItemResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'item_id' => $schema->integer()->description('ID позиции')->required(),
            'include' => $schema->string()->description('Допустимые значения: list'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $item = $this->findOwned(ShoppingItem::class, $request, 'item_id', $user);

        return $this->responses->detail($this->queryRequest($user, $this->arguments($request, 'item_id')), $item);
    }
}
