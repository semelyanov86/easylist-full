<?php

declare(strict_types=1);

namespace App\Actions\JobTask;

use App\Models\JobTask;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Незавершённые задачи пользователя по всем вакансиям, вместе с вакансией.
 */
final readonly class GetPendingTasksQuery
{
    /**
     * @return Collection<int, JobTask>
     */
    public function execute(User $user): Collection
    {
        return $user->tasks()
            ->whereNull('completed_at')
            ->with('job')
            ->latest('deadline')
            ->get();
    }
}
