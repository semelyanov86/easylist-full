<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

use App\Actions\Folder\DeleteFolderAction;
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

#[Name('delete-folder')]
#[Title('Удалить папку')]
#[Description('Удалить папку. Её списки покупок не удаляются, а остаются без папки')]
#[IsDestructive]
#[IsIdempotent]
final class DeleteFolderTool extends EasyListTool
{
    public function __construct(private readonly DeleteFolderAction $deleteFolder) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'folder_id' => $schema->integer()->description('ID папки')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $this->deleteFolder->execute($this->findOwned(Folder::class, $request, 'folder_id', $user));

        return $this->jsonApiNoContent();
    }
}
