<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\ShoppingItem\CreateShoppingItemAction;
use App\Actions\ShoppingItem\DeleteAllItemsAction;
use App\Actions\ShoppingItem\DeleteShoppingItemAction;
use App\Actions\ShoppingItem\UncrossAllItemsAction;
use App\Actions\ShoppingItem\UpdateShoppingItemAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShoppingItemRequest;
use App\Http\Requests\UpdateShoppingItemRequest;
use App\Http\Responses\Api\V1\ShoppingItemResponses;
use App\Http\Traits\JsonApiResponses;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

final class ShoppingItemController extends Controller
{
    use JsonApiResponses;

    /**
     * Получить все позиции пользователя.
     */
    public function index(Request $request, ShoppingItemResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $responses->index($request, $user);
    }

    /**
     * Создать позицию.
     */
    public function store(
        StoreShoppingItemRequest $request,
        CreateShoppingItemAction $action,
        ShoppingItemResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        /** @var array{shopping_list_id: int, name: string, description?: string|null, quantity?: int, quantity_type?: string|null, price?: int|null, is_starred?: bool, is_done?: bool, file?: string|null} $attributes */
        $attributes = $request->validatedAttributes();

        return $responses->written($request, $action->execute($user, $attributes), 201);
    }

    /**
     * Показать позицию.
     */
    public function show(Request $request, ShoppingItem $shoppingItem, ShoppingItemResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingItem->user_id !== $user->id, 403);

        return $responses->detail($request, $shoppingItem);
    }

    /**
     * Обновить позицию.
     */
    public function update(
        UpdateShoppingItemRequest $request,
        ShoppingItem $shoppingItem,
        UpdateShoppingItemAction $action,
        ShoppingItemResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingItem->user_id !== $user->id, 403);

        /** @var array{name?: string, description?: string|null, quantity?: int, quantity_type?: string|null, price?: int|null, is_starred?: bool, is_done?: bool, file?: string|null, order_column?: int} $attributes */
        $attributes = $request->validatedAttributes();

        $action->execute($shoppingItem, $attributes);

        return $responses->written($request, $shoppingItem);
    }

    /**
     * Удалить позицию.
     */
    public function destroy(Request $request, ShoppingItem $shoppingItem, DeleteShoppingItemAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingItem->user_id !== $user->id, 403);

        $action->execute($shoppingItem);

        return $this->jsonApiNoContent();
    }

    /**
     * Получить позиции из списка.
     */
    public function fromList(Request $request, ShoppingList $shoppingList, ShoppingItemResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        return $responses->fromList($request, $shoppingList);
    }

    /**
     * Снять все отметки (uncross) позиций в списке.
     */
    public function uncrossAll(Request $request, ShoppingList $shoppingList, UncrossAllItemsAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        $action->execute($shoppingList);

        return $this->jsonApiNoContent();
    }

    /**
     * Удалить все позиции из списка.
     */
    public function destroyAll(Request $request, ShoppingList $shoppingList, DeleteAllItemsAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        $action->execute($shoppingList);

        return $this->jsonApiNoContent();
    }
}
