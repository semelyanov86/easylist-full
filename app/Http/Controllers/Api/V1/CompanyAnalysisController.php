<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ai\QueueCompanyAnalysisAction;
use App\Http\Controllers\Controller;
use App\Http\Traits\JsonApiResponses;
use App\Models\Job;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

/**
 * Запуск фонового ИИ-анализа компании.
 */
final class CompanyAnalysisController extends Controller
{
    use JsonApiResponses;

    public function __invoke(Request $request, Job $job, QueueCompanyAnalysisAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($user, $job);

        return $this->jsonApiNoContent();
    }
}
