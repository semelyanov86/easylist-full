<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIncludesData;
use App\Data\JobShowData;
use App\Enums\JobInclude;
use App\Models\Job;

final readonly class GetJobWithIncludesQuery
{
    public function __construct(
        private GetCompanyInfosForJobsAction $getCompanyInfos,
    ) {}

    /**
     * Вакансия для ответа API: статус, категория, навыки и запрошенные связи.
     */
    public function execute(Job $job, JobIncludesData $includes): JobShowData
    {
        $job->load(['status', 'category', 'skills', ...$includes->eagerLoads()]);

        $companyInfo = $includes->has(JobInclude::CompanyInfo)
            ? $this->getCompanyInfos->execute(collect([$job]))[$job->id] ?? null
            : null;

        return JobShowData::fromModel($job, $companyInfo);
    }
}
