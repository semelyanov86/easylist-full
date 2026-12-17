<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Data\SkillListQueryData;
use App\Enums\SortDirection;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query-параметры справочника навыков: filter[search] и sort=title|-title.
 */
final class ListSkillsRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:search'],
            'filter.search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', 'in:title,-title'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filter.array' => 'Допустимый фильтр: search.',
            'sort.in' => 'Допустимые значения sort: title, -title.',
        ];
    }

    public function toQueryData(): SkillListQueryData
    {
        return new SkillListQueryData(
            search: $this->filled('filter.search') ? $this->string('filter.search')->toString() : null,
            direction: $this->query('sort') === '-title' ? SortDirection::Desc : SortDirection::Asc,
        );
    }
}
