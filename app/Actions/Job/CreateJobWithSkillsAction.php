<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Actions\Skill\SyncJobSkillsFromInputAction;
use App\Data\JobSkillsInputData;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateJobWithSkillsAction
{
    /**
     * Повтор транзакции при дедлоке (параллельное создание одних и тех же навыков).
     * Безопасен: каждая попытка создаёт вакансию заново. Обновление не повторяется — модель
     * после отката хранила бы уже «сохранённые» атрибуты и повторный update() ничего бы не записал.
     */
    private const int DEADLOCK_ATTEMPTS = 3;

    public function __construct(
        private CreateJobAction $createJob,
        private SyncJobSkillsFromInputAction $syncSkills,
    ) {}

    /**
     * Создать вакансию, недостающие навыки и привязки в одной транзакции:
     * при любой ошибке не остаётся ни вакансии, ни новых навыков.
     *
     * @param  array{
     *     title: string,
     *     company_name: string,
     *     job_status_id: int,
     *     job_category_id: int,
     *     description?: string|null,
     *     job_url?: string|null,
     *     resume_version_url?: string|null,
     *     salary?: int|null,
     *     location_city?: string|null,
     *     is_favorite?: bool,
     * }  $data
     */
    public function execute(User $user, array $data, ?JobSkillsInputData $skills): Job
    {
        return DB::transaction(function () use ($user, $data, $skills): Job {
            $job = $this->createJob->execute($user, $data);

            if ($skills !== null) {
                $this->syncSkills->execute($user, $job, $skills);
            }

            return $job;
        }, attempts: self::DEADLOCK_ATTEMPTS);
    }
}
