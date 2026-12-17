<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\JobSortField;
use App\Enums\SortDirection;
use Spatie\LaravelData\Data;

/**
 * Сортировка списка вакансий в API: поле из белого списка и направление.
 */
final class JobSortData extends Data
{
    public function __construct(
        public readonly JobSortField $field = JobSortField::UpdatedAt,
        public readonly SortDirection $direction = SortDirection::Desc,
    ) {}

    /**
     * Разобрать значение параметра sort (например, "-salary"). Пустое значение — сортировка по умолчанию.
     * Значение должно быть заранее проверено по allowedParameters().
     */
    public static function parse(?string $sort): self
    {
        if ($sort === null || $sort === '') {
            return new self();
        }

        $isDescending = str_starts_with($sort, '-');

        return new self(
            field: JobSortField::from($isDescending ? substr($sort, 1) : $sort),
            direction: $isDescending ? SortDirection::Desc : SortDirection::Asc,
        );
    }

    /**
     * Допустимые значения параметра sort: каждое поле по возрастанию и по убыванию (с префиксом "-").
     *
     * @return list<string>
     */
    public static function allowedParameters(): array
    {
        $fields = array_column(JobSortField::cases(), 'value');

        return [
            ...$fields,
            ...array_map(static fn (string $field): string => '-' . $field, $fields),
        ];
    }
}
