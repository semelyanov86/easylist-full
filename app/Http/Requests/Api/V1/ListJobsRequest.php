<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Data\JobIncludesData;
use App\Data\JobIndexFiltersData;
use App\Data\JobListQueryData;
use App\Data\JobSortData;
use App\Enums\SkillsMatch;
use App\Http\Traits\ParsesJobIncludes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query-параметры списка вакансий API: фильтры, сортировка, пагинация и include.
 *
 * Неизвестные ключи filter и page, некорректные значения и sort вне белого списка — ошибка 422,
 * page[size] больше максимума ограничивается, неизвестный include — ошибка 400.
 */
final class ListJobsRequest extends FormRequest
{
    use ParsesJobIncludes;

    private const array FILTER_KEYS = [
        'search', 'title', 'company_name', 'location_city', 'status_id', 'job_category_id',
        'is_favorite', 'date_from', 'date_to', 'skill_id', 'skill_ids', 'skills_match',
    ];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:' . implode(',', self::FILTER_KEYS)],
            'filter.search' => ['nullable', 'string', 'max:255'],
            'filter.title' => ['nullable', 'string', 'max:255'],
            'filter.company_name' => ['nullable', 'string', 'max:255'],
            'filter.location_city' => ['nullable', 'string', 'max:255'],
            'filter.status_id' => ['nullable', 'integer', 'min:1'],
            'filter.job_category_id' => ['nullable', 'integer', 'min:1'],
            'filter.is_favorite' => ['nullable', 'in:1,0,true,false'],
            'filter.date_from' => ['nullable', 'date'],
            'filter.date_to' => ['nullable', 'date'],
            'filter.skill_id' => ['nullable', 'integer', 'min:1'],
            'filter.skill_ids' => ['nullable', 'array', 'max:100'],
            'filter.skill_ids.*' => ['integer', 'min:1'],
            'filter.skills_match' => ['nullable', Rule::enum(SkillsMatch::class)],
            'sort' => ['nullable', 'string', Rule::in(JobSortData::allowedParameters())],
            'page' => ['sometimes', 'array:number,size'],
            'page.number' => ['nullable', 'integer', 'min:1'],
            'page.size' => ['nullable', 'integer', 'min:1'],
            'include' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'filter.array' => 'Допустимые фильтры: ' . implode(', ', self::FILTER_KEYS) . '.',
            'filter.is_favorite.in' => 'Фильтр is_favorite принимает значения 1, 0, true или false.',
            'sort.in' => 'Допустимые значения sort: ' . implode(', ', JobSortData::allowedParameters()) . '.',
            'page.array' => 'Допустимые параметры пагинации: page[number], page[size].',
        ];
    }

    /**
     * Проверенные параметры в виде DTO.
     */
    public function toQueryData(): JobListQueryData
    {
        $filters = new JobIndexFiltersData(
            search: $this->optionalString('filter.search'),
            status_id: $this->optionalInteger('filter.status_id'),
            date_from: $this->optionalString('filter.date_from'),
            date_to: $this->optionalString('filter.date_to'),
            job_category_id: $this->optionalInteger('filter.job_category_id'),
            is_favorite: $this->filled('filter.is_favorite') ? $this->boolean('filter.is_favorite') : null,
            title: $this->optionalString('filter.title'),
            company_name: $this->optionalString('filter.company_name'),
            location_city: $this->optionalString('filter.location_city'),
            skill_id: $this->optionalInteger('filter.skill_id'),
            skill_ids: $this->integerList('filter.skill_ids'),
            skills_match: $this->enum('filter.skills_match', SkillsMatch::class) ?? SkillsMatch::Any,
        );

        return new JobListQueryData(
            filters: $filters,
            sort: JobSortData::parse($this->optionalString('sort')),
            includes: JobIncludesData::forList($this->parseJobIncludes($this)),
            page_number: $this->optionalInteger('page.number') ?? 1,
            page_size: min($this->optionalInteger('page.size') ?? JobListQueryData::DEFAULT_PAGE_SIZE, JobListQueryData::MAX_PAGE_SIZE),
        );
    }

    /**
     * Список id можно передать массивом (filter[skill_ids][]=1) или строкой через запятую (filter[skill_ids]=1,2).
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        $filter = $this->query('filter');

        if (is_array($filter) && is_string($filter['skill_ids'] ?? null)) {
            $filter['skill_ids'] = array_map(trim(...), explode(',', $filter['skill_ids']));
            $this->query->set('filter', $filter);
        }
    }

    private function optionalString(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->toString() : null;
    }

    private function optionalInteger(string $key): ?int
    {
        return $this->filled($key) ? $this->integer($key) : null;
    }

    /**
     * @return list<int>
     */
    private function integerList(string $key): array
    {
        $values = $this->input($key);
        $integers = [];

        foreach (is_array($values) ? $values : [] as $value) {
            if (is_numeric($value)) {
                $integers[] = (int) $value;
            }
        }

        return array_values(array_unique($integers));
    }
}
