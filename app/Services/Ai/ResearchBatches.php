<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiTask;
use App\Jobs\AnalyzeCompanyJob;
use App\Jobs\FindContactsJob;
use App\Models\Job;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

final class ResearchBatches
{
    public function start(Job $job, AiTask $task): void
    {
        $key = $this->key($job->id, $task);
        Cache::lock($key . ':dispatch', 30)->block(5, function () use ($key, $job, $task): void {
            if ($this->status($job->id, $task) === 'pending') {
                return;
            }

            $work = match ($task) {
                AiTask::Company => new AnalyzeCompanyJob($job->id),
                AiTask::Contacts => new FindContactsJob($job->user_id, $job->id),
                default => throw new InvalidArgumentException('Задача не поддерживает фоновое исследование'),
            };

            $batch = Bus::batch([$work])->name($key)->dispatch();
            Cache::put($key, $batch->id, now()->addDay());
        });
    }

    public function status(int $jobId, AiTask $task): ?string
    {
        if (config('ai.provider') !== 'openai') {
            return null;
        }

        $id = Cache::get($this->key($jobId, $task));
        $batch = is_string($id) ? Bus::findBatch($id) : null;

        return match (true) {
            $batch === null => null,
            $batch->hasFailures(), $batch->cancelled() => 'failed',
            $batch->finished() => 'completed',
            default => 'pending',
        };
    }

    private function key(int $jobId, AiTask $task): string
    {
        return "ai:research:{$jobId}:{$task->value}";
    }
}
