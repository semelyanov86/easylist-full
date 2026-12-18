<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Job\CreateJobWithSkillsAction;
use App\Actions\Job\DeleteJobAction;
use App\Actions\Job\MoveJobToStatusAction;
use App\Actions\Job\ShareJobAction;
use App\Actions\Job\ToggleFavoriteAction;
use App\Actions\Job\UpdateJobWithSkillsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListJobsRequest;
use App\Http\Requests\Api\V1\StoreJobRequest;
use App\Http\Requests\Api\V1\UpdateJobRequest;
use App\Http\Requests\MoveJobRequest;
use App\Http\Responses\Api\V1\JobResponses;
use App\Http\Traits\JsonApiResponses;
use App\Models\Job;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class JobController extends Controller
{
    use JsonApiResponses;

    /**
     * Список вакансий с фильтрацией, сортировкой, пагинацией и include.
     */
    public function index(ListJobsRequest $request, JobResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $responses->page($request, $user);
    }

    /**
     * Детальный просмотр вакансии.
     */
    public function show(Request $request, Job $job, JobResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        return $responses->detail($request, $job);
    }

    /**
     * Создать вакансию (навыки — по id или по названиям).
     */
    public function store(
        StoreJobRequest $request,
        CreateJobWithSkillsAction $action,
        JobResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $job = $action->execute($user, $request->jobAttributes(), $request->skillsInput());

        return $responses->written($request, $job, 201);
    }

    /**
     * Обновить вакансию: PUT — основные поля целиком, PATCH — только переданные поля.
     */
    public function update(
        UpdateJobRequest $request,
        Job $job,
        UpdateJobWithSkillsAction $action,
        JobResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($user, $job, $request->jobAttributes(), $request->skillsInput());

        return $responses->written($request, $job);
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
        JobResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($user, $job, $request->statusId());

        return $responses->written($request, $job);
    }

    /**
     * Переключить статус избранного.
     */
    public function toggleFavorite(
        Request $request,
        Job $job,
        ToggleFavoriteAction $action,
        JobResponses $responses,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        $action->execute($job);

        return $responses->written($request, $job);
    }

    /**
     * Сгенерировать публичную ссылку (назначить uuid).
     */
    public function share(Request $request, Job $job, ShareJobAction $action, JobResponses $responses): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        abort_if($job->user_id !== $user->id, 403);

        return $responses->shared($job, $action->execute($job));
    }
}
