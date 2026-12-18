<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\Folder\CreateFolderAction;
use App\Http\Requests\StoreFolderRequest;
use App\Http\Responses\Api\V1\FolderResponses;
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

#[Name('create-folder')]
#[Title('Создать папку')]
#[Description('Создать папку для списков покупок')]
#[IsDestructive(false)]
final class CreateFolderTool extends EasyListTool
{
    public function __construct(
        private readonly CreateFolderAction $createFolder,
        private readonly FolderResponses $responses,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Название папки')->required(),
            'icon' => $schema->string()->description('Иконка папки'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $folderRequest = $this->validatedRequest(StoreFolderRequest::class, $user, $this->jsonApiBody('folders', $this->arguments($request)));

        /** @var array{name: string, icon?: string|null} $attributes */
        $attributes = $folderRequest->validatedAttributes();

        return $this->responses->written($folderRequest, $this->createFolder->execute($user, $attributes), 201);
    }
}
