<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('show-folder')]
#[Title('Папка')]
#[Description('Показать папку по ID')]
#[IsReadOnly]
#[IsIdempotent]
final class ShowFolderTool extends EasyListTool
{
    public function __construct(private readonly FolderResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'folder_id' => $schema->integer()->description('ID папки (см. list-folders)')->required(),
            'include' => $schema->string()->description('Допустимые значения: lists'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $folder = $this->findOwned(Folder::class, $request, 'folder_id', $user);

        return $this->responses->detail($this->queryRequest($user, $this->arguments($request, 'folder_id')), $folder);
    }
}
