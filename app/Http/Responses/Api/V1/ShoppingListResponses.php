<?php

declare(strict_types=1);

namespace App\Http\Responses\Api\V1;

use App\Actions\ShoppingList\GetFolderShoppingListsAction;
use App\Actions\ShoppingList\GetShoppingListDataAction;
use App\Actions\ShoppingList\GetUserShoppingListsAction;
use App\Data\ShoppingListData;
use App\Http\Resources\Api\V1\FolderResource;
use App\Http\Resources\Api\V1\ShoppingItemResource;
use App\Http\Resources\Api\V1\ShoppingListResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\Folder;
use App\Models\ShoppingList;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * JSON:API-ответы со списками покупок — общие для REST API и MCP-инструментов.
 */
final readonly class ShoppingListResponses
{
    use JsonApiResponses;

    private const array ALLOWED_INCLUDES = ['folder', 'items'];

    public function __construct(
        private GetUserShoppingListsAction $getLists,
        private GetShoppingListDataAction $getListData,
        private GetFolderShoppingListsAction $getFolderLists,
    ) {}

    /**
     * Все списки пользователя; include=folder,items добавляет папки и позиции.
     */
    public function index(Request $request, User $user): JsonResponse
    {
        $includes = $this->includes($request);
        $withFolder = in_array('folder', $includes, true);
        $withItems = in_array('items', $includes, true);

        $lists = $this->getLists->execute($user, $withFolder, $withItems);

        return $this->jsonApiList($this->resources($request, $lists), $this->listsIncluded($request, $lists, $withFolder, $withItems));
    }

    /**
     * Список; include=folder,items добавляет папку и позиции.
     */
    public function detail(Request $request, ShoppingList $shoppingList): JsonResponse
    {
        $includes = $this->includes($request);
        $withItems = in_array('items', $includes, true);
        $withFolder = in_array('folder', $includes, true);

        if ($withItems) {
            $shoppingList->load('items');
        }

        if ($withFolder) {
            $shoppingList->load('folder');
        }

        $listData = $this->getListData->execute($shoppingList, $withItems, $withFolder);

        $included = [];
        foreach ($withItems ? $listData->items ?? [] : [] as $item) {
            $included[] = new ShoppingItemResource($item)->toArray($request);
        }

        if ($withFolder && $listData->folder !== null) {
            $included[] = new FolderResource($listData->folder)->toArray($request);
        }

        return $this->jsonApiSingle(new ShoppingListResource($listData)->toArray($request), $included);
    }

    /**
     * Список после записи.
     */
    public function written(Request $request, ShoppingList $shoppingList, int $status = 200): JsonResponse
    {
        $listData = $this->getListData->execute($shoppingList->refresh());

        return $this->jsonApiSingle(new ShoppingListResource($listData)->toArray($request), status: $status);
    }

    /**
     * Списки из папки.
     */
    public function fromFolder(Request $request, Folder $folder): JsonResponse
    {
        return $this->jsonApiList($this->resources($request, $this->getFolderLists->execute($folder)));
    }

    /**
     * @return list<string>
     */
    private function includes(Request $request): array
    {
        $includes = $this->parseIncludes($request);
        $this->validateIncludes($includes, self::ALLOWED_INCLUDES);

        return $includes;
    }

    /**
     * @param  Collection<int, ShoppingListData>  $lists
     * @return list<array<string, mixed>>
     */
    private function resources(Request $request, Collection $lists): array
    {
        return array_values($lists->map(
            fn (ShoppingListData $list): array => new ShoppingListResource($list)->toArray($request),
        )->all());
    }

    /**
     * Папки (без повторов), затем позиции всех списков.
     *
     * @param  Collection<int, ShoppingListData>  $lists
     * @return list<array<string, mixed>>
     */
    private function listsIncluded(Request $request, Collection $lists, bool $withFolder, bool $withItems): array
    {
        $included = [];

        if ($withFolder) {
            $seenFolders = [];
            foreach ($lists as $list) {
                if ($list->folder !== null && $list->folder_id !== null && ! isset($seenFolders[$list->folder_id])) {
                    $included[] = new FolderResource($list->folder)->toArray($request);
                    $seenFolders[$list->folder_id] = true;
                }
            }
        }

        if ($withItems) {
            foreach ($lists as $list) {
                foreach ($list->items ?? [] as $item) {
                    $included[] = new ShoppingItemResource($item)->toArray($request);
                }
            }
        }

        return $included;
    }
}
