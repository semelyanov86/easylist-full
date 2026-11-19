<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

final class JobIndexFiltersData extends Data
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?int $status_id = null,
        public readonly ?string $date_from = null,
        public readonly ?string $date_to = null,
        public readonly ?int $job_category_id = null,
        public readonly ?bool $is_favorite = null,
        public readonly ?string $sort = null,
    ) {}

    /**
     * Те же фильтры без статуса: счётчики во вкладках статусов не должны зависеть от выбранной вкладки.
     */
    public function withoutStatus(): self
    {
        return new self(
            search: $this->search,
            status_id: null,
            date_from: $this->date_from,
            date_to: $this->date_to,
            job_category_id: $this->job_category_id,
            is_favorite: $this->is_favorite,
            sort: $this->sort,
        );
    }
}
