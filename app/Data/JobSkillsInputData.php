<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Новый набор навыков вакансии: существующие навыки по id и/или названия (найти или создать).
 * Пустые списки означают очистку навыков.
 */
final class JobSkillsInputData extends Data
{
    /**
     * @param  list<int>  $ids
     * @param  list<string>  $titles
     */
    public function __construct(
        public readonly array $ids = [],
        public readonly array $titles = [],
    ) {}
}
