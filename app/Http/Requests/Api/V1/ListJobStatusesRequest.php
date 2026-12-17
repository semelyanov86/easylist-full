<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query-параметры справочника статусов: filter[job_category_id] ограничивает только счётчики вакансий.
 */
final class ListJobStatusesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:job_category_id'],
            'filter.job_category_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filter.array' => 'Допустимый фильтр: job_category_id.',
        ];
    }

    public function jobCategoryId(): ?int
    {
        return $this->filled('filter.job_category_id') ? $this->integer('filter.job_category_id') : null;
    }
}
