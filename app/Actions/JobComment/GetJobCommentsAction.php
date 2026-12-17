<?php

declare(strict_types=1);

namespace App\Actions\JobComment;

use App\Data\JobCommentData;
use App\Models\Job;

final readonly class GetJobCommentsAction
{
    /**
     * @return list<JobCommentData>
     */
    public function execute(Job $job): array
    {
        $comments = $job->comments()
            ->with('user:id,name')
            ->latest()
            ->get();

        return array_values($comments->map(JobCommentData::fromModel(...))->all());
    }
}
