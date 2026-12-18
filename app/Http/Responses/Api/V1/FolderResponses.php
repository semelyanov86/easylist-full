<?php

declare(strict_types=1);

namespace App\Http\Responses\Api\V1;

use App\Actions\Folder\GetFolderDataAction;
use App\Actions\Folder\GetUserFoldersAction;
use App\Http\Resources\Api\V1\FolderResource;
use App\Http\Resources\Api\V1\ShoppingListResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON:API-ответы с папками списков покупок — общие для REST API и MCP-инструментов.
 */
final readonly class FolderResponses
{
    use JsonApiResponses;

    private const array ALLOWED_INCLUDES = ['lists'];

    public function __construct(
        private GetUserFoldersAction $getFolders,
        private GetFolderDataAction $getFolderData,
    ) {}

    /**
     * Все папки пользователя; include=lists добавляет их списки.
     */
    public function index(Request $request, User $user): JsonResponse
    {
        $withLists = $this->withLists($request);
        $folders = $this->getFolders->execute($user, $withLists);

        /** @var list<array<string, mixed>> $data */
        $data = $folders->map(
            fn ($folder): array => new FolderResource($folder)->toArray($request),
        )->all();

        $included = [];
        if ($withLists) {
            foreach ($folders as $folder) {
                foreach ($folder->lists ?? [] as $list) {
                    $included[] = new ShoppingListResource($list)->toArray($request);
                }
            }
        }

        return $this->jsonApiList($data, $included);
    }

    /**
     * Папка; include=lists добавляет её списки.
     */
    public function detail(Request $request, Folder $folder): JsonResponse
    {
        $withLists = $this->withLists($request);

        if ($withLists) {
            $folder->load('lists');
        }

        $folderData = $this->getFolderData->execute($folder, $withLists);

        $included = [];
        if ($withLists) {
            foreach ($folderData->lists ?? [] as $list) {
                $included[] = new ShoppingListResource($list)->toArray($request);
            }
        }

        return $this->jsonApiSingle(new FolderResource($folderData)->toArray($request), $included);
    }

    /**
     * Папка после записи.
     */
    public function written(Request $request, Folder $folder, int $status = 200): JsonResponse
    {
        $folderData = $this->getFolderData->execute($folder->refresh());

        return $this->jsonApiSingle(new FolderResource($folderData)->toArray($request), status: $status);
    }

    private function withLists(Request $request): bool
    {
        $includes = $this->parseIncludes($request);
        $this->validateIncludes($includes, self::ALLOWED_INCLUDES);

        return in_array('lists', $includes, true);
    }
}
