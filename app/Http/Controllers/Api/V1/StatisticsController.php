<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\Api\V1\StatisticsResponses;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Статистика дашборда — единый эндпоинт для API-клиентов.
 */
final class StatisticsController extends Controller
{
    public function __invoke(Request $request, StatisticsResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $responses->summary($user, $request->integer('funnel_category_id') ?: null);
    }
}
