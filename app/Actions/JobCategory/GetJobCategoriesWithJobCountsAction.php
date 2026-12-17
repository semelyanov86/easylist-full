<?php

declare(strict_types=1);

namespace App\Actions\JobCategory;

use App\Data\JobCategoryData;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class GetJobCategoriesWithJobCountsAction
{
    /**
     * Категории пользователя в его порядке с числом неудалённых вакансий.
     *
     * @return Collection<int, JobCategoryData>
     */
    public function execute(User $user): Collection
    {
        $categories = $user->jobCategories()
            ->withCount(['jobs' => static function (Builder $jobs) use ($user): void {
                $jobs->where('job_listings.user_id', $user->id);
            }])
            ->ordered()
            ->orderBy('id')
            ->get();

        return JobCategoryData::collect($categories);
    }
}
