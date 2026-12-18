<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\ShoppingList\CreateShoppingListAction;
use App\Actions\ShoppingList\DeleteShoppingListAction;
use App\Actions\ShoppingList\GetPublicShoppingListAction;
use App\Actions\ShoppingList\SendShoppingListEmailAction;
use App\Actions\ShoppingList\UpdateShoppingListAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\SendListEmailRequest;
use App\Http\Requests\StoreShoppingListRequest;
use App\Http\Requests\UpdateShoppingListRequest;
use App\Http\Responses\Api\V1\ShoppingListResponses;
use App\Http\Resources\Api\V1\ShoppingItemResource;
use App\Http\Resources\Api\V1\ShoppingListResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\Folder;
use App\Models\ShoppingList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

final class ShoppingListController extends Controller
{
    use JsonApiResponses;

    /**
     * Получить все списки пользователя.
     */
    public function index(Request $request, ShoppingListResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $responses->index($request, $user);
    }

    /**
     * Создать список.
     */
    public function store(
        StoreShoppingListRequest $request,
        CreateShoppingListAction $action,
        ShoppingListResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        /** @var array{folder_id: int, name: string, icon?: string|null, is_public?: bool} $attributes */
        $attributes = $request->validatedAttributes();

        return $responses->written($request, $action->execute($user, $attributes), 201);
    }

    /**
     * Показать список.
     */
    public function show(Request $request, ShoppingList $shoppingList, ShoppingListResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        return $responses->detail($request, $shoppingList);
    }

    /**
     * Обновить список.
     */
    public function update(
        UpdateShoppingListRequest $request,
        ShoppingList $shoppingList,
        UpdateShoppingListAction $action,
        ShoppingListResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        /** @var array{name?: string, icon?: string|null, folder_id?: int, is_public?: bool, order_column?: int} $attributes */
        $attributes = $request->validatedAttributes();

        $action->execute($user, $shoppingList, $attributes);

        return $responses->written($request, $shoppingList);
    }

    /**
     * Удалить список.
     */
    public function destroy(Request $request, ShoppingList $shoppingList, DeleteShoppingListAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        $action->execute($shoppingList);

        return $this->jsonApiNoContent();
    }

    /**
     * Получить списки из папки.
     */
    public function fromFolder(Request $request, Folder $folder, ShoppingListResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($folder->user_id !== $user->id, 403);

        return $responses->fromFolder($request, $folder);
    }

    /**
     * Публичный просмотр списка по UUID (без авторизации).
     */
    public function publicShow(Request $request, string $uuid, GetPublicShoppingListAction $action): JsonResponse
    {
        $listData = $action->execute($uuid);
        $resource = new ShoppingListResource($listData);

        $included = [];
        if ($listData->items !== null) {
            foreach ($listData->items as $item) {
                $included[] = new ShoppingItemResource($item)->toArray($request);
            }
        }

        return $this->jsonApiSingle($resource->toArray($request), $included);
    }

    /**
     * Отправить список по email.
     */
    public function sendEmail(
        SendListEmailRequest $request,
        ShoppingList $shoppingList,
        SendShoppingListEmailAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($shoppingList->user_id !== $user->id, 403);

        /** @var array{email: string} $attributes */
        $attributes = $request->validatedAttributes();

        $action->execute($shoppingList, $attributes['email']);

        return $this->jsonApiNoContent();
    }
}
