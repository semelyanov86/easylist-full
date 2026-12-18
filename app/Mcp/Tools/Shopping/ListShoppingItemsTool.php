<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Http\Responses\Api\V1\ShoppingItemResponses;
use App\Mcp\Tools\EasyListTool;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-shopping-items')]
#[Title('Все позиции покупок')]
#[Description('Получить все позиции покупок пользователя')]
#[IsReadOnly]
#[IsIdempotent]
final class ListShoppingItemsTool extends EasyListTool
{
    public function __construct(private readonly ShoppingItemResponses $responses) {}

    protected function run(Request $request, User $user): JsonResponse
    {
        return $this->responses->index($this->queryRequest($user), $user);
    }
}
