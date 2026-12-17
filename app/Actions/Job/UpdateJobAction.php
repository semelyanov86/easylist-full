<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Models\Job;
use App\Models\User;

final readonly class UpdateJobAction
{
    /**
     * Обновить переданные поля вакансии. Статус и категория проверяются, только если они переданы.
     *
     * @param  array{
     *     title?: string,
     *     company_name?: string,
     *     job_status_id?: int,
     *     job_category_id?: int,
     *     description?: string|null,
     *     job_url?: string|null,
     *     resume_version_url?: string|null,
     *     salary?: int|null,
     *     location_city?: string|null,
     *     is_favorite?: bool,
     * }  $data
     */
    public function execute(User $user, Job $job, array $data): void
    {
        if (array_key_exists('job_status_id', $data)) {
            $statusBelongsToUser = $user->jobStatuses()
                ->where('id', $data['job_status_id'])
                ->exists();

            abort_if(! $statusBelongsToUser, 403);
        }

        if (array_key_exists('job_category_id', $data)) {
            $categoryBelongsToUser = $user->jobCategories()
                ->where('id', $data['job_category_id'])
                ->exists();

            abort_if(! $categoryBelongsToUser, 403);
        }

        $job->update($data);
    }
}
