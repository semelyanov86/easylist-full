<?php

declare(strict_types=1);

namespace App\Http\Responses\Api\V1;

use App\Actions\Job\GetJobListPageQuery;
use App\Actions\Job\GetJobWithIncludesQuery;
use App\Data\JobIncludesData;
use App\Http\Requests\Api\V1\ListJobsRequest;
use App\Http\Traits\ParsesJobIncludes;
use App\Http\Traits\RendersJobsJsonApi;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON:API-ответы с вакансиями — общие для REST API и MCP-инструментов.
 */
final readonly class JobResponses
{
    use ParsesJobIncludes;
    use RendersJobsJsonApi;

    public function __construct(
        private GetJobListPageQuery $getJobs,
        private GetJobWithIncludesQuery $getJob,
    ) {}

    /**
     * Страница списка вакансий с фильтрами, сортировкой и include; для категории — только её вакансии.
     */
    public function page(ListJobsRequest $request, User $user, ?JobCategory $category = null): JsonResponse
    {
        $query = $request->toQueryData();

        if ($category instanceof JobCategory) {
            $query = $query->withCategoryScope($category->id);
        }

        return $this->jobListResponse($request, $this->getJobs->execute($user, $query), $query->includes);
    }

    /**
     * Вакансия с include из запроса; статус, категория и навыки — всегда.
     */
    public function detail(Request $request, Job $job): JsonResponse
    {
        $includes = JobIncludesData::forDetail($this->parseJobIncludes($request));

        return $this->jobResponse($request, $this->getJob->execute($job, $includes), $includes);
    }

    /**
     * Вакансия после записи: актуальные данные из БД, статус, категория и навыки в included.
     */
    public function written(Request $request, Job $job, int $status = 200): JsonResponse
    {
        $includes = JobIncludesData::forDetail();

        return $this->jobResponse($request, $this->getJob->execute($job->refresh(), $includes), $includes, $status);
    }

    /**
     * UUID публичной ссылки на вакансию.
     */
    public function shared(Job $job, string $uuid): JsonResponse
    {
        return $this->jsonApiSingle([
            'type' => 'jobs',
            'id' => (string) $job->id,
            'attributes' => ['uuid' => $uuid],
        ]);
    }
}
