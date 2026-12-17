<?php

declare(strict_types=1);

namespace App\Actions\JobDocument;

use App\Data\JobDocumentData;
use App\Models\Job;

final readonly class GetJobDocumentsAction
{
    /**
     * @return list<JobDocumentData>
     */
    public function execute(Job $job): array
    {
        $documents = $job->documents()
            ->with('user:id,name')
            ->latest()
            ->get();

        return array_values($documents->map(JobDocumentData::fromModel(...))->all());
    }
}
