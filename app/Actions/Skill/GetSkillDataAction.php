<?php

declare(strict_types=1);

namespace App\Actions\Skill;

use App\Data\SkillData;
use App\Models\Skill;

final readonly class GetSkillDataAction
{
    /**
     * Навык с числом вакансий, как в справочнике.
     */
    public function execute(Skill $skill): SkillData
    {
        return SkillData::from(
            Skill::query()->whereKey($skill->id)->withJobsCount()->sole(),
        );
    }
}
