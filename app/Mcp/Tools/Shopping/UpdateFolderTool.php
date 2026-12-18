<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\Folder\UpdateFolderAction;
use App\Http\Requests\UpdateFolderRequest;
use App\Http\Responses\Api\V1\FolderResponses;
use App\Models\Folder;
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

#[Name('update-folder')]
#[Title('Изменить папку')]
#[Description('Обновить папку')]
#[IsDestructive(false)]
#[IsIdempotent]
final class UpdateFolderTool extends EasyListTool
{
    public function __construct(
        private readonly UpdateFolderAction $updateFolder,
        private readonly FolderResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'folder_id' => $schema->integer()->description('ID папки')->required(),
            'name' => $schema->string()->description('Название папки'),
            'icon' => $schema->string()->description('Иконка папки'),
            'order_column' => $schema->integer()->description('Порядок сортировки'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $folder = $this->findOwned(Folder::class, $request, 'folder_id', $user);
        $body = $this->jsonApiBody('folders', $this->arguments($request, 'folder_id'), $folder);
        $folderRequest = $this->validatedRequest(UpdateFolderRequest::class, $user, $body, 'PATCH');

        /** @var array{name?: string, icon?: string|null, order_column?: int} $attributes */
        $attributes = $folderRequest->validatedAttributes();

        $this->updateFolder->execute($folder, $attributes);

        return $this->responses->written($folderRequest, $folder);
    }
}
