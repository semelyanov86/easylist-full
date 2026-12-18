<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingList\CreateShoppingListAction;
use App\Http\Requests\StoreShoppingListRequest;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create-shopping-list')]
#[Title('Создать список покупок')]
#[Description('Создать список покупок')]
#[IsDestructive(false)]
final class CreateShoppingListTool extends EasyListTool
{
    public function __construct(
        private readonly CreateShoppingListAction $createList,
        private readonly ShoppingListResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'folder_id' => $schema->integer()->description('ID папки (см. list-folders); без него список создаётся вне папки'),
            'name' => $schema->string()->description('Название списка')->required(),
            'icon' => $schema->string()->description('Иконка списка'),
            'is_public' => $schema->boolean()->description('Публичный доступ'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $listRequest = $this->validatedRequest(StoreShoppingListRequest::class, $user, $this->jsonApiBody('lists', $this->arguments($request)));

        /** @var array{folder_id?: int|null, name: string, icon?: string|null, is_public?: bool} $attributes */
        $attributes = $listRequest->validatedAttributes();

        return $this->responses->written($listRequest, $this->createList->execute($user, $attributes), 201);
    }
}
