<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Http\Responses\Api\V1\ShoppingListResponses;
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

#[Name('list-shopping-lists')]
#[Title('Списки покупок')]
#[Description('Получить все списки покупок пользователя')]
#[IsReadOnly]
#[IsIdempotent]
final class ListShoppingListsTool extends EasyListTool
{
    public function __construct(private readonly ShoppingListResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'include' => $schema->string()->description('Допустимые значения через запятую: folder, items'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        return $this->responses->index($this->queryRequest($user, $this->arguments($request)), $user);
    }
}
