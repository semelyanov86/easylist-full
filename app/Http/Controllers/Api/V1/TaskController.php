<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\Api\V1\TaskResponses;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TaskController extends Controller
{
    /**
     * Получить незавершённые задачи текущего пользователя.
     */
    public function index(Request $request, TaskResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $responses->pending($request, $user);
    }
}
