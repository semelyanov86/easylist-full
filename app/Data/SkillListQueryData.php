<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SortDirection;
use Spatie\LaravelData\Data;

/**
 * Параметры справочника навыков API: поиск по подстроке и направление сортировки по названию.
 */
final class SkillListQueryData extends Data
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly SortDirection $direction = SortDirection::Asc,
    ) {}
}
