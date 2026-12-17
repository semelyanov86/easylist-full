<?php

declare(strict_types=1);

namespace App\Actions\JobTask;

use App\Data\JobTaskData;
use App\Models\Job;

final readonly class GetJobTasksAction
{
    /**
     * @return list<JobTaskData>
     */
    public function execute(Job $job): array
    {
        $tasks = $job->tasks()
            ->latest()
            ->get();

        return array_values($tasks->map(JobTaskData::fromModel(...))->all());
    }
}
