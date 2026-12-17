<?php

declare(strict_types=1);

namespace App\Actions\Skill;

use App\Data\JobSkillsInputData;
use App\Models\Job;
use App\Models\Skill;
use App\Models\User;

final readonly class SyncJobSkillsFromInputAction
{
    public function __construct(
        private FindOrCreateSkillAction $findOrCreateSkill,
        private SyncJobSkillsAction $syncJobSkills,
    ) {}

    /**
     * Заменить навыки вакансии: навыки по id плюс найденные или созданные по названиям.
     *
     * Названия, совпадающие без учёта регистра и пробелов, считаются одним навыком.
     * Навыки создаются в порядке нормализованных названий, чтобы параллельные запросы
     * брали блокировки уникального индекса в одном порядке. Вызывать внутри транзакции.
     */
    public function execute(User $user, Job $job, JobSkillsInputData $skills): void
    {
        $titles = [];

        foreach ($skills->titles as $title) {
            $titles[Skill::normalizeTitle($title)] ??= $title;
        }

        ksort($titles, SORT_STRING);

        $skillIds = $skills->ids;

        foreach ($titles as $title) {
            $skillIds[] = $this->findOrCreateSkill->execute($user, $title)->id;
        }

        $this->syncJobSkills->execute($user, $job, array_values(array_unique($skillIds)));
    }
}
