<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\JobStatus\GetJobStatusesWithJobCountsAction;
use App\Data\JobStatusData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListJobStatusesRequest;
use App\Http\Resources\Api\V1\JobStatusResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class JobStatusController extends Controller
{
    use JsonApiResponses;

    /**
     * Все статусы пользователя в его порядке с числом вакансий (необязательно — в рамках категории).
     */
    public function index(ListJobStatusesRequest $request, GetJobStatusesWithJobCountsAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var list<array<string, mixed>> $data */
        $data = $action->execute($user, $request->jobCategoryId())->map(
            fn (JobStatusData $status): array => new JobStatusResource($status)->toArray($request),
        )->values()->all();

        return $this->jsonApiList($data);
    }
}
