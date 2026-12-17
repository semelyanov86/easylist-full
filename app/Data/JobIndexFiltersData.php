<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\SkillsMatch;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;

final class JobIndexFiltersData extends Data
{
    /**
     * Фильтры, помеченные Hidden, используются только API и не попадают в props веб-страницы.
     *
     * @param  list<int>  $skill_ids
     */
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?int $status_id = null,
        public readonly ?string $date_from = null,
        public readonly ?string $date_to = null,
        public readonly ?int $job_category_id = null,
        public readonly ?bool $is_favorite = null,
        public readonly ?string $sort = null,
        #[Hidden]
        public readonly ?string $title = null,
        #[Hidden]
        public readonly ?string $company_name = null,
        #[Hidden]
        public readonly ?string $location_city = null,
        #[Hidden]
        public readonly ?int $skill_id = null,
        #[Hidden]
        public readonly array $skill_ids = [],
        #[Hidden]
        public readonly SkillsMatch $skills_match = SkillsMatch::Any,
    ) {}

    /**
     * Те же фильтры без статуса: счётчики во вкладках статусов не должны зависеть от выбранной вкладки.
     */
    public function withoutStatus(): self
    {
        return $this->copyWith(statusId: null, jobCategoryId: $this->job_category_id);
    }

    /**
     * Те же фильтры, ограниченные категорией.
     */
    public function withCategory(int $jobCategoryId): self
    {
        return $this->copyWith(statusId: $this->status_id, jobCategoryId: $jobCategoryId);
    }

    private function copyWith(?int $statusId, ?int $jobCategoryId): self
    {
        return new self(
            search: $this->search,
            status_id: $statusId,
            date_from: $this->date_from,
            date_to: $this->date_to,
            job_category_id: $jobCategoryId,
            is_favorite: $this->is_favorite,
            sort: $this->sort,
            title: $this->title,
            company_name: $this->company_name,
            location_city: $this->location_city,
            skill_id: $this->skill_id,
            skill_ids: $this->skill_ids,
            skills_match: $this->skills_match,
        );
    }
}
