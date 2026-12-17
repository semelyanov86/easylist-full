<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\CompanyInfoData;
use App\Models\CompanyInfo;
use App\Models\Job;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class GetCompanyInfosForJobsAction
{
    /**
     * Найти данные о компаниях для набора вакансий одним запросом.
     *
     * Компания сопоставляется с вакансией по названию и городу средствами БД, с её правилами сравнения строк
     * (в MySQL utf8mb4_unicode_ci — без учёта регистра и диакритики), как и прежний запрос для одной вакансии.
     * Вакансия без города сопоставляется только с записью без города. При нескольких совпадениях берётся первая по id.
     *
     * @param  Collection<int, Job>  $jobs
     * @return array<int, CompanyInfoData> данные компании по id вакансии
     */
    public function execute(Collection $jobs): array
    {
        if ($jobs->isEmpty()) {
            return [];
        }

        $companies = CompanyInfo::query()
            ->select(['company_infos.*', 'job_listings.id as matched_job_id'])
            ->join('job_listings', 'job_listings.company_name', '=', 'company_infos.name')
            ->whereIn('job_listings.id', $jobs->pluck('id'))
            ->where(static function (Builder $query): void {
                $query->whereColumn('job_listings.location_city', 'company_infos.city')
                    ->orWhere(static function (Builder $bothEmpty): void {
                        $bothEmpty->whereNull('job_listings.location_city')->whereNull('company_infos.city');
                    });
            })
            ->orderBy('company_infos.id')
            ->get();

        $result = [];

        foreach ($companies as $company) {
            $jobId = $company->getAttribute('matched_job_id');

            if (is_numeric($jobId)) {
                $result[(int) $jobId] ??= CompanyInfoData::from($company);
            }
        }

        return $result;
    }
}
