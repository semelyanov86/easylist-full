<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIndexFiltersData;
use App\Data\JobListItemData;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class GetUserJobsQuery
{
    public function __construct(
        private ApplyJobFiltersAction $applyFilters,
    ) {}

    /**
     * @return LengthAwarePaginator<int, JobListItemData>
     */
    public function execute(User $user, JobIndexFiltersData $filters, int $perPage = 15): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, JobListItemData> */
        return JobListItemData::collect(
            $this->buildQuery($user, $filters)->paginate($perPage)->withQueryString(),
        );
    }

    /**
     * @return HasMany<Job, User>
     */
    private function buildQuery(User $user, JobIndexFiltersData $filters): HasMany
    {
        $query = $user->jobs()
            ->with(['status', 'category', 'skills'])->latest('updated_at');

        $this->applyFilters->execute($query->getQuery(), $filters);

        return $query;
    }
}
