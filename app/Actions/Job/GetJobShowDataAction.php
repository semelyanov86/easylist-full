<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIncludesData;
use App\Data\JobShowData;
use App\Enums\AiTask;
use App\Enums\JobInclude;
use App\Models\Job;
use App\Services\Ai\ResearchBatches;

final readonly class GetJobShowDataAction
{
    public function __construct(
        private GetJobActivityTimelineAction $getActivityTimeline,
        private GetCompanyInfosForJobsAction $getCompanyInfos,
        private ResearchBatches $research,
    ) {}

    /**
     * Загрузить полные данные вакансии для страницы просмотра.
     */
    public function execute(Job $job): JobShowData
    {
        $companyResearch = $this->research->status($job->id, AiTask::Company);
        $contactResearch = $this->research->status($job->id, AiTask::Contacts);

        $job->load([
            'status',
            'category',
            'skills',
            ...JobIncludesData::forDetail(JobInclude::cases())->eagerLoads(),
        ]);

        $companyInfo = $this->getCompanyInfos->execute(collect([$job]))[$job->id] ?? null;

        return JobShowData::fromModel(
            $job,
            companyInfo: $companyInfo,
            activities: $this->getActivityTimeline->execute($job),
            companyResearchStatus: $companyResearch,
            contactResearchStatus: $contactResearch,
        );
    }
}
