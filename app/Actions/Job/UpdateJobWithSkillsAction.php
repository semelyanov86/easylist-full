<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Actions\Skill\SyncJobSkillsFromInputAction;
use App\Data\JobSkillsInputData;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class UpdateJobWithSkillsAction
{
    public function __construct(
        private UpdateJobAction $updateJob,
        private SyncJobSkillsFromInputAction $syncSkills,
    ) {}

    /**
     * Обновить переданные поля вакансии и, если навыки переданы, заменить их — в одной транзакции.
     * Без навыков (null) текущие навыки вакансии не меняются.
     *
     * @param  array{
     *     title?: string,
     *     company_name?: string,
     *     job_status_id?: int,
     *     job_category_id?: int,
     *     description?: string|null,
     *     job_url?: string|null,
     *     resume_version_url?: string|null,
     *     salary?: int|null,
     *     location_city?: string|null,
     *     is_favorite?: bool,
     * }  $data
     */
    public function execute(User $user, Job $job, array $data, ?JobSkillsInputData $skills): void
    {
        DB::transaction(function () use ($user, $job, $data, $skills): void {
            $this->updateJob->execute($user, $job, $data);

            if ($skills !== null) {
                $this->syncSkills->execute($user, $job, $skills);
            }
        });
    }
}
