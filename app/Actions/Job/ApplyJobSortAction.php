<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobSortData;
use App\Enums\JobSortField;
use App\Models\Job;
use App\Models\JobStatus;
use Illuminate\Database\Eloquent\Builder;

final readonly class ApplyJobSortAction
{
    /**
     * Применить сортировку списка вакансий. Колонки берутся только из белого списка JobSortField.
     *
     * Статус сортируется по пользовательскому порядку статусов (order_column), внутри статуса —
     * по дате обновления (новые выше). Пустые зарплата и город всегда в конце. Последним ключом
     * всегда идёт id, чтобы порядок был детерминированным и пагинация стабильной.
     *
     * @param  Builder<Job>  $query
     */
    public function execute(Builder $query, JobSortData $sort): void
    {
        $direction = $sort->direction->value;

        if ($sort->field === JobSortField::Status) {
            $query
                ->orderBy(
                    JobStatus::query()
                        ->select('job_statuses.order_column')
                        ->whereColumn('job_statuses.id', 'job_listings.job_status_id'),
                    $direction,
                )
                ->orderBy('job_listings.job_status_id', $direction)
                ->latest('job_listings.updated_at')
                ->orderByDesc('job_listings.id');

            return;
        }

        $column = $sort->field->column();

        if ($sort->field->isNullable()) {
            $query->orderByRaw($column . ' is null');
        }

        $query
            ->orderBy($column, $direction)
            ->orderBy('job_listings.id', $direction);
    }
}
