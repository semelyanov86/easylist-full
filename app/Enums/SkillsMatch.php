<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Режим фильтрации вакансий по нескольким навыкам.
 */
enum SkillsMatch: string
{
    /** Есть хотя бы один из навыков. */
    case Any = 'any';

    /** Есть все навыки. */
    case All = 'all';

    /**
     * Список всех строковых значений.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
