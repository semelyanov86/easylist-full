<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\ShoppingList\UpdateShoppingListAction;
use App\Http\Requests\UpdateShoppingListRequest;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update-shopping-list')]
#[Title('Изменить список покупок')]
#[Description('Обновить список покупок')]
#[IsDestructive(false)]
#[IsIdempotent]
final class UpdateShoppingListTool extends EasyListTool
{
    public function __construct(
        private readonly UpdateShoppingListAction $updateList,
        private readonly ShoppingListResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'list_id' => $schema->integer()->description('ID списка')->required(),
            'name' => $schema->string()->description('Название списка'),
            'icon' => $schema->string()->description('Иконка'),
            'folder_id' => $schema->integer()->description('ID папки (см. list-folders)'),
            'is_public' => $schema->boolean()->description('Публичный доступ'),
            'order_column' => $schema->integer()->description('Порядок сортировки'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $list = $this->findOwned(ShoppingList::class, $request, 'list_id', $user);
        $body = $this->jsonApiBody('lists', $this->arguments($request, 'list_id'), $list);
        $listRequest = $this->validatedRequest(UpdateShoppingListRequest::class, $user, $body, 'PATCH');

        /** @var array{name?: string, icon?: string|null, folder_id?: int|null, is_public?: bool, order_column?: int} $attributes */
        $attributes = $listRequest->validatedAttributes();

        $this->updateList->execute($user, $list, $attributes);

        return $this->responses->written($listRequest, $list);
    }
}
