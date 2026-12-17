<?php

declare(strict_types=1);

namespace App\Data;

use App\Models\JobDocument;
use Spatie\LaravelData\Data;

final class JobDocumentData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?string $description,
        public readonly string $category,
        public readonly string $category_label,
        public readonly ?string $file_path,
        public readonly ?string $original_filename,
        public readonly ?string $mime_type,
        public readonly ?int $file_size,
        public readonly ?string $external_url,
        public readonly string $author_name,
        public readonly string $created_at,
    ) {}

    /**
     * Автор берётся из загруженной связи user.
     */
    public static function fromModel(JobDocument $document): self
    {
        return new self(
            id: $document->id,
            title: $document->title,
            description: $document->description,
            category: $document->category->value,
            category_label: $document->category->label(),
            file_path: $document->file_path,
            original_filename: $document->original_filename,
            mime_type: $document->mime_type,
            file_size: $document->file_size,
            external_url: $document->external_url,
            author_name: $document->user->name ?? '',
            created_at: $document->created_at?->toISOString() ?? '',
        );
    }
}
