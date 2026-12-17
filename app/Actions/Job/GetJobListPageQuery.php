<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobListQueryData;
use App\Data\JobShowData;
use App\Enums\JobInclude;
use App\Models\Job;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Страница списка вакансий API: одна реализация для /jobs и /job-categories/{id}/jobs.
 */
final readonly class GetJobListPageQuery
{
    public function __construct(
        private ApplyJobFiltersAction $applyFilters,
        private ApplyJobSortAction $applySort,
        private GetCompanyInfosForJobsAction $getCompanyInfos,
    ) {}

    /**
     * Номер страницы передаётся явно, глобальный resolver пагинации не используется.
     *
     * @return LengthAwarePaginator<int, JobShowData>
     */
    public function execute(User $user, JobListQueryData $query): LengthAwarePaginator
    {
        $builder = $user->jobs()
            ->getQuery()
            ->with(['status', 'category', 'skills', ...$query->includes->eagerLoads()]);

        $this->applyFilters->execute($builder, $query->filters);
        $this->applySort->execute($builder, $query->sort);

        $paginator = $builder->paginate(
            perPage: $query->page_size,
            columns: ['job_listings.*'],
            page: $query->page_number,
        );

        $companyInfos = $query->includes->has(JobInclude::CompanyInfo)
            ? $this->getCompanyInfos->execute($paginator->getCollection())
            : [];

        return $paginator->through(
            static fn (Job $job): JobShowData => JobShowData::fromModel($job, $companyInfos[$job->id] ?? null),
        );
    }
}
