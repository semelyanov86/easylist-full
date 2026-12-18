<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Account;

use App\Data\UserData;
use App\Http\Resources\Api\V1\UserResource;
use App\Mcp\Tools\EasyListTool;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-me')]
#[Title('Текущий пользователь')]
#[Description('Получить текущего авторизованного пользователя')]
#[IsReadOnly]
#[IsIdempotent]
final class GetMeTool extends EasyListTool
{
    protected function run(Request $request, User $user): JsonResponse
    {
        return $this->jsonApiSingle(new UserResource(UserData::fromModel($user))->toArray($this->queryRequest($user)));
    }
}
