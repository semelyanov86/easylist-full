<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Data\SkillData;
use Illuminate\Http\Request;
use Spatie\LaravelData\Optional;

/**
 * @property SkillData $resource
 */
final class SkillResource extends BaseJsonApiResource
{
    protected function resourceType(): string
    {
        return 'skills';
    }

    /**
     * @return array<string, mixed>
     */
    protected function resourceAttributes(Request $request): array
    {
        $attributes = ['title' => $this->resource->title];

        if (! $this->resource->jobs_count instanceof Optional) {
            $attributes['jobs_count'] = $this->resource->jobs_count;
        }

        return $attributes;
    }
}
