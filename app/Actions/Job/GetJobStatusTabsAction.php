<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIndexFiltersData;
use App\Data\StatusTabData;
use App\Models\Job;
use App\Models\JobStatus;
use App\Models\User;
use Illuminate\Support\Collection;
use App\Enums\StatusColor;

final readonly class GetJobStatusTabsAction
{
    public function __construct(
        private ApplyJobFiltersAction $applyFilters,
    ) {}

    /**
     * Вкладки статусов с количеством вакансий. Если переданы фильтры, счётчики учитывают
     * все фильтры, кроме самого статуса.
     *
     * @return Collection<int, StatusTabData>
     */
    public function execute(User $user, ?JobIndexFiltersData $filters = null): Collection
    {
        $query = Job::query()->where('user_id', $user->id);

        if ($filters !== null) {
            $this->applyFilters->execute($query, $filters->withoutStatus());
        }

        /** @var Collection<int, int> $counts */
        $counts = $query
            ->selectRaw('job_status_id, count(*) as jobs_count')
            ->groupBy('job_status_id')
            ->pluck('jobs_count', 'job_status_id');

        /** @var Collection<int, StatusTabData> */
        return $user->jobStatuses()->ordered()->get()->map(
            function (JobStatus $status) use ($counts): StatusTabData {
                /** @var StatusColor $color */
                $color = $status->color;

                return new StatusTabData(
                    id: $status->id,
                    title: $status->title,
                    color: $color,
                    count: $counts->get($status->id, 0),
                );
            },
        );
    }
}
