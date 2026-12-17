<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

/**
 * Проверенные параметры списка вакансий API: фильтры, сортировка, include и страница.
 */
final class JobListQueryData extends Data
{
    public const int DEFAULT_PAGE_SIZE = 15;

    public const int MAX_PAGE_SIZE = 100;

    public function __construct(
        public readonly JobIndexFiltersData $filters,
        public readonly JobSortData $sort,
        public readonly JobIncludesData $includes,
        public readonly int $page_number = 1,
        public readonly int $page_size = self::DEFAULT_PAGE_SIZE,
    ) {}

    /**
     * Ограничить выборку категорией из URL: она важнее фильтра из query-параметров.
     */
    public function withCategoryScope(int $jobCategoryId): self
    {
        return new self(
            filters: $this->filters->withCategory($jobCategoryId),
            sort: $this->sort,
            includes: $this->includes,
            page_number: $this->page_number,
            page_size: $this->page_size,
        );
    }
}
