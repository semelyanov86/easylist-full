<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIndexFiltersData;
use App\Models\Job;
use Illuminate\Database\Eloquent\Builder;

final readonly class ApplyJobFiltersAction
{
    /**
     * Применить фильтры списка вакансий (поиск, статус, категория, избранное, даты) к запросу.
     *
     * @param  Builder<Job>  $query
     */
    public function execute(Builder $query, JobIndexFiltersData $filters): void
    {
        if ($filters->search !== null && $filters->search !== '') {
            $search = '%' . $filters->search . '%';
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', $search)
                    ->orWhere('company_name', 'like', $search)
                    ->orWhere('location_city', 'like', $search);
            });
        }

        if ($filters->status_id !== null) {
            $query->where('job_status_id', $filters->status_id);
        }

        if ($filters->job_category_id !== null) {
            $query->where('job_category_id', $filters->job_category_id);
        }

        if ($filters->is_favorite !== null) {
            $query->where('is_favorite', $filters->is_favorite);
        }

        if ($filters->date_from !== null && $filters->date_from !== '') {
            $query->whereDate('created_at', '>=', $filters->date_from);
        }

        if ($filters->date_to !== null && $filters->date_to !== '') {
            $query->whereDate('created_at', '<=', $filters->date_to);
        }
    }
}
