<?php

declare(strict_types=1);

namespace App\Actions\Skill;

use App\Models\Job;
use App\Models\User;

final readonly class SyncJobSkillsAction
{
    /**
     * Синхронизирует навыки вакансии, фильтруя только навыки текущего пользователя.
     *
     * Проверка принадлежности — блокирующее (текущее) чтение: внутри транзакции MySQL REPEATABLE READ
     * обычное чтение не увидело бы навык, который параллельный запрос создал и зафиксировал после начала
     * этой транзакции (его возвращает FindOrCreateSkillAction), и такой навык молча не привязался бы.
     *
     * @param  list<int>  $skillIds
     */
    public function execute(User $user, Job $job, array $skillIds): void
    {
        $validSkillIds = $user->skills()
            ->whereIn('id', $skillIds)
            ->sharedLock()
            ->pluck('id')
            ->all();

        $job->skills()->sync($validSkillIds);
    }
}
