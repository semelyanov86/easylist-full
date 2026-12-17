<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Job\CreateJobWithSkillsAction;
use App\Actions\Job\DeleteJobAction;
use App\Actions\Job\GetJobListPageQuery;
use App\Actions\Job\GetJobWithIncludesQuery;
use App\Actions\Job\MoveJobToStatusAction;
use App\Actions\Job\ShareJobAction;
use App\Actions\Job\ToggleFavoriteAction;
use App\Actions\Job\UpdateJobWithSkillsAction;
use App\Data\JobIncludesData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListJobsRequest;
use App\Http\Requests\Api\V1\StoreJobRequest;
use App\Http\Requests\Api\V1\UpdateJobRequest;
use App\Http\Requests\MoveJobRequest;
use App\Http\Traits\ParsesJobIncludes;
use App\Http\Traits\RendersJobsJsonApi;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class JobController extends Controller
{
    use ParsesJobIncludes;
    use RendersJobsJsonApi;

    /**
     * Список вакансий с фильтрацией, сортировкой, пагинацией и include.
     */
    public function index(ListJobsRequest $request, GetJobListPageQuery $getJobs): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = $request->toQueryData();

        return $this->jobListResponse($request, $getJobs->execute($user, $query), $query->includes);
    }

    /**
     * Детальный просмотр вакансии.
     */
    public function show(Request $request, Job $job, GetJobWithIncludesQuery $getJob): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $includes = JobIncludesData::forDetail($this->parseJobIncludes($request));

        return $this->jobResponse($request, $getJob->execute($job, $includes), $includes);
    }

    /**
     * Создать вакансию (навыки — по id или по названиям).
     */
    public function store(
        StoreJobRequest $request,
        CreateJobWithSkillsAction $action,
        GetJobWithIncludesQuery $getJob,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $job = $action->execute($user, $request->jobAttributes(), $request->skillsInput());

        return $this->writtenJobResponse($request, $job, $getJob, 201);
    }

    /**
     * Обновить вакансию: PUT — основные поля целиком, PATCH — только переданные поля.
     */
    public function update(
        UpdateJobRequest $request,
        Job $job,
        UpdateJobWithSkillsAction $action,
        GetJobWithIncludesQuery $getJob,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($user, $job, $request->jobAttributes(), $request->skillsInput());

        return $this->writtenJobResponse($request, $job, $getJob);
    }

    /**
     * Удалить вакансию.
     */
    public function destroy(Request $request, Job $job, DeleteJobAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($job);

        return $this->jsonApiNoContent();
    }

    /**
     * Переместить вакансию в другой статус.
     */
    public function moveStatus(
        MoveJobRequest $request,
        Job $job,
        MoveJobToStatusAction $action,
        GetJobWithIncludesQuery $getJob,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        /** @var int $statusId */
        $statusId = $request->validated('status_id');

        $action->execute($user, $job, $statusId);

        return $this->writtenJobResponse($request, $job, $getJob);
    }

    /**
     * Переключить статус избранного.
     */
    public function toggleFavorite(
        Request $request,
        Job $job,
        ToggleFavoriteAction $action,
        GetJobWithIncludesQuery $getJob,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($job);

        return $this->writtenJobResponse($request, $job, $getJob);
    }

    /**
     * Сгенерировать публичную ссылку (назначить uuid).
     */
    public function share(Request $request, Job $job, ShareJobAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $uuid = $action->execute($job);

        return $this->jsonApiSingle([
            'type' => 'jobs',
            'id' => (string) $job->id,
            'attributes' => ['uuid' => $uuid],
        ]);
    }

    /**
     * Ответ с вакансией после записи: актуальные данные из БД, статус, категория и навыки в included.
     */
    private function writtenJobResponse(
        Request $request,
        Job $job,
        GetJobWithIncludesQuery $getJob,
        int $status = 200,
    ): JsonResponse {
        $includes = JobIncludesData::forDetail();

        return $this->jobResponse($request, $getJob->execute($job->refresh(), $includes), $includes, $status);
    }
}
