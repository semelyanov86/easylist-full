<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Ai\AnalyzeCompanyAction;
use App\Models\Job;
use App\Concerns\Jobs\ConfiguresResearchQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Фоновый запуск ИИ-анализа компании.
 */
final class AnalyzeCompanyJob implements ShouldQueue
{
    use ConfiguresResearchQueue;
    use Queueable;

    public function __construct(
        private readonly int $jobId,
    ) {
        $this->configureResearchQueue();
    }

    public function handle(AnalyzeCompanyAction $action): void
    {
        $job = Job::findOrFail($this->jobId);

        $action->execute($job);
    }
}
