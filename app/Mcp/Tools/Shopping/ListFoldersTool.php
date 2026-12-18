<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Shopping;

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
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-folders')]
#[Title('Папки списков покупок')]
#[Description('Получить все папки пользователя (для списков покупок)')]
#[IsReadOnly]
#[IsIdempotent]
final class ListFoldersTool extends EasyListTool
{
    public function __construct(private readonly FolderResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'include' => $schema->string()->description('Допустимые значения: lists'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        return $this->responses->index($this->queryRequest($user, $this->arguments($request)), $user);
    }
}
