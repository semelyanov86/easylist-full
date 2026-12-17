<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Data\JobCategoryData;
use Illuminate\Http\Request;
use Spatie\LaravelData\Optional;

/**
 * @property JobCategoryData $resource
 */
final class JobCategoryResource extends BaseJsonApiResource
{
    protected function resourceType(): string
    {
        return 'job-categories';
    }

    /**
     * @return array<string, mixed>
     */
    protected function resourceAttributes(Request $request): array
    {
        $attributes = [
            'title' => $this->resource->title,
            'description' => $this->resource->description,
            'currency' => $this->resource->currency->value,
            'currency_symbol' => $this->resource->currency_symbol,
            'order_column' => $this->resource->order_column,
        ];

        if (! $this->resource->jobs_count instanceof Optional) {
            $attributes['jobs_count'] = $this->resource->jobs_count;
        }

        return $attributes;
    }
}
