<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Folder\CreateFolderAction;
use App\Actions\Folder\DeleteFolderAction;
use App\Actions\Folder\UpdateFolderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFolderRequest;
use App\Http\Requests\UpdateFolderRequest;
use App\Http\Responses\Api\V1\FolderResponses;
use App\Http\Traits\JsonApiResponses;
use App\Models\Folder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

final class FolderController extends Controller
{
    use JsonApiResponses;

    /**
     * Получить все папки пользователя.
     */
    public function index(Request $request, FolderResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $responses->index($request, $user);
    }

    /**
     * Создать папку.
     */
    public function store(StoreFolderRequest $request, CreateFolderAction $action, FolderResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{name: string, icon?: string|null} $attributes */
        $attributes = $request->validatedAttributes();

        return $responses->written($request, $action->execute($user, $attributes), 201);
    }

    /**
     * Показать папку.
     */
    public function show(Request $request, Folder $folder, FolderResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($folder->user_id !== $user->id, 403);

        return $responses->detail($request, $folder);
    }

    /**
     * Обновить папку.
     */
    public function update(
        UpdateFolderRequest $request,
        Folder $folder,
        UpdateFolderAction $action,
        FolderResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($folder->user_id !== $user->id, 403);

        /** @var array{name?: string, icon?: string|null, order_column?: int} $attributes */
        $attributes = $request->validatedAttributes();

        $action->execute($folder, $attributes);

        return $responses->written($request, $folder);
    }

    /**
     * Удалить папку.
     */
    public function destroy(Request $request, Folder $folder, DeleteFolderAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($folder->user_id !== $user->id, 403);

        $action->execute($folder);

        return $this->jsonApiNoContent();
    }
}
