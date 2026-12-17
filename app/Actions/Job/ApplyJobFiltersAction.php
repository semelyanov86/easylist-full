<?php

declare(strict_types=1);

namespace App\Actions\Job;

use App\Data\JobIndexFiltersData;
use App\Enums\SkillsMatch;
use App\Models\Job;
use App\Models\Skill;
use App\Support\LikeSearch;
use Closure;
use Illuminate\Database\Eloquent\Builder;

final readonly class ApplyJobFiltersAction
{
    /**
     * @phpstan-assert-if-true non-empty-string $value
     */
    private static function isFilled(?string $value): bool
    {
        return $value !== null && $value !== '';
    }

    /**
     * @param  list<int>  $skillIds
     * @return Closure(Builder<Skill>): void
     */
    private static function ownSkillsConstraint(array $skillIds): Closure
    {
        return static function (Builder $skills) use ($skillIds): void {
            $skills->whereIn('skills.id', $skillIds)
                ->whereColumn('skills.user_id', 'job_listings.user_id');
        };
    }

    /**
     * Применить фильтры списка вакансий к запросу. Разные фильтры объединяются через AND,
     * общий поиск ищет подстроку в названии, компании или городе (OR).
     *
     * @param  Builder<Job>  $query
     */
    public function execute(Builder $query, JobIndexFiltersData $filters): void
    {
        if (self::isFilled($filters->search)) {
            $search = $filters->search;
            $query->where(function (Builder $q) use ($search): void {
                LikeSearch::whereContains($q, 'job_listings.title', $search);
                LikeSearch::whereContains($q, 'job_listings.company_name', $search, 'or');
                LikeSearch::whereContains($q, 'job_listings.location_city', $search, 'or');
            });
        }

        if (self::isFilled($filters->title)) {
            LikeSearch::whereContains($query, 'job_listings.title', $filters->title);
        }

        if (self::isFilled($filters->company_name)) {
            LikeSearch::whereContains($query, 'job_listings.company_name', $filters->company_name);
        }

        if (self::isFilled($filters->location_city)) {
            LikeSearch::whereContains($query, 'job_listings.location_city', $filters->location_city);
        }

        if ($filters->status_id !== null) {
            $query->where('job_listings.job_status_id', $filters->status_id);
        }

        if ($filters->job_category_id !== null) {
            $query->where('job_listings.job_category_id', $filters->job_category_id);
        }

        if ($filters->is_favorite !== null) {
            $query->where('job_listings.is_favorite', $filters->is_favorite);
        }

        if (self::isFilled($filters->date_from)) {
            $query->whereDate('job_listings.created_at', '>=', $filters->date_from);
        }

        if (self::isFilled($filters->date_to)) {
            $query->whereDate('job_listings.created_at', '<=', $filters->date_to);
        }

        $this->applySkillsFilter($query, $filters);
    }

    /**
     * Навыки: skill_id — отдельный фильтр (AND с остальными), skill_ids — хотя бы один из списка (any)
     * или все (all). Учитываются только навыки владельца вакансии.
     *
     * @param  Builder<Job>  $query
     */
    private function applySkillsFilter(Builder $query, JobIndexFiltersData $filters): void
    {
        if ($filters->skill_id !== null) {
            $query->whereHas('skills', self::ownSkillsConstraint([$filters->skill_id]));
        }

        $skillIds = array_values(array_unique($filters->skill_ids));

        if ($skillIds === []) {
            return;
        }

        if ($filters->skills_match === SkillsMatch::All) {
            $query->whereHas('skills', self::ownSkillsConstraint($skillIds), '=', count($skillIds));

            return;
        }

        $query->whereHas('skills', self::ownSkillsConstraint($skillIds));
    }
}
