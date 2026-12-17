<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\JobComment;
use Spatie\LaravelData\Data;

final class JobCommentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $body,
        public readonly string $author_name,
        public readonly int $user_id,
        public readonly string $created_at,
    ) {}

    /**
     * Автор берётся из загруженной связи user.
     */
    public static function fromModel(JobComment $comment): self
    {
        return new self(
            id: $comment->id,
            body: $comment->body,
            author_name: $comment->user->name ?? '',
            user_id: $comment->user_id,
            created_at: $comment->created_at?->toISOString() ?? '',
        );
    }
}
