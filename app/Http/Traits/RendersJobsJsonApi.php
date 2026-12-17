<?php

declare(strict_types=1);

namespace App\Http\Traits;

use App\Data\JobIncludesData;
use App\Data\JobShowData;
use App\Http\Resources\Api\V1\JobResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Ответы API с вакансиями: одна вакансия и пагинированный список сериализуются одним JobResource.
 */
trait RendersJobsJsonApi
{
    use JsonApiResponses;

    protected function jobResponse(
        Request $request,
        JobShowData $job,
        JobIncludesData $includes,
        int $status = 200,
    ): JsonResponse {
        $resource = new JobResource($job, $includes);

        return $this->jsonApiSingle($resource->toArray($request), $resource->buildIncluded($request), $status);
    }

    /**
     * @param  LengthAwarePaginator<int, JobShowData>  $jobs
     */
    protected function jobListResponse(Request $request, LengthAwarePaginator $jobs, JobIncludesData $includes): JsonResponse
    {
        $data = [];
        $included = [];

        foreach ($jobs->items() as $job) {
            $resource = new JobResource($job, $includes);
            $data[] = $resource->toArray($request);
            $included = [...$included, ...$resource->buildIncluded($request)];
        }

        return $this->jsonApiPaginated($request, $jobs, $data, $included);
    }
}
