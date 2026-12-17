<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\JobTask;
use Spatie\LaravelData\Data;

final class JobTaskData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $user_id,
        public readonly string $title,
        public readonly ?string $external_id,
        public readonly ?string $deadline,
        public readonly ?string $completed_at,
        public readonly string $created_at,
    ) {}

    public static function fromModel(JobTask $task): self
    {
        return new self(
            id: $task->id,
            user_id: $task->user_id,
            title: $task->title,
            external_id: $task->external_id,
            deadline: $task->deadline?->toISOString(),
            completed_at: $task->completed_at?->toISOString(),
            created_at: $task->created_at?->toISOString() ?? '',
        );
    }
}
