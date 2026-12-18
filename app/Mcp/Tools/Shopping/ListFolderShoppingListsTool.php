<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Http\Responses\Api\V1\ShoppingListResponses;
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

#[Name('list-folder-shopping-lists')]
#[Title('Списки покупок в папке')]
#[Description('Получить списки покупок из определённой папки')]
#[IsReadOnly]
#[IsIdempotent]
final class ListFolderShoppingListsTool extends EasyListTool
{
    public function __construct(private readonly ShoppingListResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'folder_id' => $schema->integer()->description('ID папки (см. list-folders)')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $folder = $this->findOwned(Folder::class, $request, 'folder_id', $user);

        return $this->responses->fromFolder($this->queryRequest($user), $folder);
    }
}
