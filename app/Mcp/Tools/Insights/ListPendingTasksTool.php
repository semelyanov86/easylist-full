<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Insights;

use App\Http\Responses\Api\V1\TaskResponses;
use App\Mcp\Tools\EasyListTool;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list-pending-tasks')]
#[Title('Незавершённые задачи')]
#[Description('Получить незавершённые задачи текущего пользователя')]
#[IsReadOnly]
#[IsIdempotent]
final class ListPendingTasksTool extends EasyListTool
{
    public function __construct(private readonly TaskResponses $responses) {}

    protected function run(Request $request, User $user): JsonResponse
    {
        return $this->responses->pending($this->queryRequest($user), $user);
    }
}
