<?php

declare(strict_types=1);

namespace App\Actions\JobStatus;

use App\Data\JobStatusData;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class GetJobStatusesWithJobCountsAction
{
    /**
     * Все статусы пользователя в его порядке (включая статусы без вакансий) с числом неудалённых вакансий.
     * Категория ограничивает только подсчёт: список статусов от неё не зависит.
     *
     * @return Collection<int, JobStatusData>
     */
    public function execute(User $user, ?int $jobCategoryId = null): Collection
    {
        $statuses = $user->jobStatuses()
            ->withCount(['jobs' => static function (Builder $jobs) use ($user, $jobCategoryId): void {
                $jobs->where('job_listings.user_id', $user->id)
                    ->when($jobCategoryId !== null, static fn (Builder $query): Builder => $query->where('job_listings.job_category_id', $jobCategoryId));
            }])
            ->ordered()
            ->orderBy('id')
            ->get();

        return JobStatusData::collect($statuses);
    }
}
