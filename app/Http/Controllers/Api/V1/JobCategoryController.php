<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Job\GetJobListPageQuery;
use App\Actions\JobCategory\GetJobCategoriesWithJobCountsAction;
use App\Data\JobCategoryData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListJobsRequest;
use App\Http\Resources\Api\V1\JobCategoryResource;
use App\Http\Traits\RendersJobsJsonApi;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class JobCategoryController extends Controller
{
    use RendersJobsJsonApi;

    /**
     * Получить все списки (категории) пользователя с числом вакансий.
     */
    public function index(Request $request, GetJobCategoriesWithJobCountsAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var list<array<string, mixed>> $data */
        $data = $action->execute($user)->map(
            fn (JobCategoryData $category): array => new JobCategoryResource($category)->toArray($request),
        )->values()->all();

        return $this->jsonApiList($data);
    }

    /**
     * Получить список (категорию) по id.
     */
    public function show(Request $request, JobCategory $jobCategory): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($jobCategory->user_id !== $user->id, 403);

        $data = JobCategoryData::from($jobCategory);
        $resource = new JobCategoryResource($data);

        return $this->jsonApiSingle($resource->toArray($request));
    }

    /**
     * Вакансии списка: те же фильтры, сортировка, пагинация и include, что у /jobs.
     * Категория из URL заменяет filter[job_category_id].
     */
    public function jobs(ListJobsRequest $request, JobCategory $jobCategory, GetJobListPageQuery $getJobs): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($jobCategory->user_id !== $user->id, 403);

        $query = $request->toQueryData()->withCategoryScope($jobCategory->id);

        return $this->jobListResponse($request, $getJobs->execute($user, $query), $query->includes);
    }
}
