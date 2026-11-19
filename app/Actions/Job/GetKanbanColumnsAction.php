<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIndexFiltersData;
use App\Data\JobListItemData;
use App\Data\KanbanColumnData;
use App\Models\JobStatus;
use App\Models\User;
use Illuminate\Support\Collection;
use App\Enums\StatusColor;

final readonly class GetKanbanColumnsAction
{
    private const int MAX_JOBS = 200;

    public function __construct(
        private ApplyJobFiltersAction $applyFilters,
    ) {}

    /**
     * @return Collection<int, KanbanColumnData>
     */
    public function execute(User $user, JobIndexFiltersData $filters): Collection
    {
        $statuses = $user->jobStatuses()->ordered()->get();

        $query = $user->jobs()->with(['status', 'category', 'skills'])->latest('updated_at');

        $this->applyFilters->execute($query->getQuery(), $filters);

        $allJobs = $query->limit(self::MAX_JOBS)->get();
        $grouped = $allJobs->groupBy('job_status_id');

        /** @var Collection<int, KanbanColumnData> */
        return $statuses->map(function (JobStatus $status) use ($grouped): KanbanColumnData {
            /** @var StatusColor $color */
            $color = $status->color;

            $jobs = $grouped->get($status->id, collect());

            return new KanbanColumnData(
                statusId: $status->id,
                title: $status->title,
                color: $color,
                jobs: array_values(JobListItemData::collect($jobs)->all()),
            );
        });
    }
}
