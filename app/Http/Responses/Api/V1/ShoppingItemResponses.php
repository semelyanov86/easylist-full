<?php

declare(strict_types=1);

namespace App\Http\Responses\Api\V1;

use App\Actions\ShoppingItem\GetListItemsAction;
use App\Actions\ShoppingItem\GetShoppingItemDataAction;
use App\Actions\ShoppingItem\GetUserItemsAction;
use App\Actions\ShoppingList\GetShoppingListDataAction;
use App\Data\ShoppingItemData;
use App\Http\Resources\Api\V1\ShoppingItemResource;
use App\Http\Resources\Api\V1\ShoppingListResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * JSON:API-ответы с позициями списков покупок — общие для REST API и MCP-инструментов.
 */
final readonly class ShoppingItemResponses
{
    use JsonApiResponses;

    private const array ALLOWED_INCLUDES = ['list'];

    public function __construct(
        private GetUserItemsAction $getItems,
        private GetListItemsAction $getListItems,
        private GetShoppingItemDataAction $getItemData,
        private GetShoppingListDataAction $getListData,
    ) {}

    /**
     * Все позиции пользователя.
     */
    public function index(Request $request, User $user): JsonResponse
    {
        return $this->jsonApiList($this->resources($request, $this->getItems->execute($user)));
    }

    /**
     * Позиции из списка.
     */
    public function fromList(Request $request, ShoppingList $shoppingList): JsonResponse
    {
        return $this->jsonApiList($this->resources($request, $this->getListItems->execute($shoppingList)));
    }

    /**
     * Позиция; include=list добавляет её список.
     */
    public function detail(Request $request, ShoppingItem $shoppingItem): JsonResponse
    {
        $includes = $this->parseIncludes($request);
        $this->validateIncludes($includes, self::ALLOWED_INCLUDES);

        $resource = new ShoppingItemResource($this->getItemData->execute($shoppingItem));

        $included = [];
        if (in_array('list', $includes, true)) {
            $resource->withListRelationship();
            $shoppingItem->load('shoppingList');

            if ($shoppingItem->shoppingList !== null) {
                $included[] = new ShoppingListResource($this->getListData->execute($shoppingItem->shoppingList))->toArray($request);
            }
        }

        return $this->jsonApiSingle($resource->toArray($request), $included);
    }

    /**
     * Позиция после записи.
     */
    public function written(Request $request, ShoppingItem $shoppingItem, int $status = 200): JsonResponse
    {
        $itemData = $this->getItemData->execute($shoppingItem->refresh());

        return $this->jsonApiSingle(new ShoppingItemResource($itemData)->toArray($request), status: $status);
    }

    /**
     * @param  Collection<int, ShoppingItemData>  $items
     * @return list<array<string, mixed>>
     */
    private function resources(Request $request, Collection $items): array
    {
        return array_values($items->map(
            fn (ShoppingItemData $item): array => new ShoppingItemResource($item)->toArray($request),
        )->all());
    }
}
