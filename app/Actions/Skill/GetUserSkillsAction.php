<?php

declare(strict_types=1);

namespace App\Actions\Skill;

use App\Data\SkillData;
use App\Data\SkillListQueryData;
use App\Models\Skill;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Support\Collection;

final readonly class GetUserSkillsAction
{
    /**
     * Весь справочник навыков пользователя (без ограничения количества) с числом вакансий.
     * Поиск по подстроке без учёта регистра, сортировка по названию.
     *
     * @return Collection<int, SkillData>
     */
    public function execute(User $user, SkillListQueryData $query): Collection
    {
        $builder = $user->skills()->getQuery()->withJobsCount();

        if ($query->search !== null && $query->search !== '') {
            LikeSearch::whereContains($builder, 'skills.title_normalized', Skill::normalizeTitle($query->search));
        }

        $skills = $builder
            ->orderBy('skills.title', $query->direction->value)
            ->orderBy('skills.id', $query->direction->value)
            ->get();

        return SkillData::collect($skills);
    }
}
