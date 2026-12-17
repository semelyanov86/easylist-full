<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Data\JobSkillsInputData;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;

/**
 * Общие правила записи вакансии через API (плоский JSON).
 *
 * Статус, категория и навыки по id должны принадлежать пользователю (иначе 422).
 * Навыки передаются либо id в skill_ids, либо названиями в skills, но не обоими полями сразу.
 * Отсутствие обоих полей не меняет навыки, пустой список или null их очищает.
 */
abstract class JobWriteRequest extends FormRequest
{
    public const int MAX_SKILLS = 100;

    /**
     * Сообщения в формате, который понимает внешний клиент: какое поле и что с ним не так.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'job_status_id.exists' => 'Статус не найден среди статусов пользователя.',
            'job_category_id.exists' => 'Категория не найдена среди категорий пользователя.',
            'skill_ids.*.exists' => 'Навык не найден среди навыков пользователя.',
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->has('skills') && $this->has('skill_ids')) {
                    $validator->errors()->add(
                        'skills',
                        'Передайте навыки либо названиями в skills, либо идентификаторами в skill_ids, но не обоими полями сразу.',
                    );
                }
            },
        ];
    }

    /**
     * Новый набор навыков или null, если навыки в запросе не переданы.
     */
    public function skillsInput(): ?JobSkillsInputData
    {
        if (! $this->has('skills') && ! $this->has('skill_ids')) {
            return null;
        }

        /** @var list<int|string>|null $ids */
        $ids = $this->validated('skill_ids');

        /** @var list<string>|null $titles */
        $titles = $this->validated('skills');

        return new JobSkillsInputData(
            ids: array_map(intval(...), $ids ?? []),
            titles: $titles ?? [],
        );
    }

    /**
     * Правила полей вакансии. В частичном обновлении основные поля можно не передавать,
     * но переданные не могут быть пустыми.
     *
     * @return array<string, array<mixed>>
     */
    protected function jobRules(bool $partial): array
    {
        /** @var User $user */
        $user = $this->user();

        $required = $partial ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$required, 'string', 'max:255'],
            'company_name' => [...$required, 'string', 'max:255'],
            'job_status_id' => [...$required, 'integer', Rule::exists('job_statuses', 'id')->where('user_id', $user->id)],
            'job_category_id' => [...$required, 'integer', Rule::exists('job_categories', 'id')->where('user_id', $user->id)],
            'description' => ['nullable', 'string'],
            'job_url' => ['nullable', 'string', 'url', 'max:255'],
            'resume_version_url' => ['nullable', 'string', 'max:255'],
            'salary' => ['nullable', 'integer', 'min:0'],
            'location_city' => ['nullable', 'string', 'max:255'],
            'is_favorite' => ['sometimes', 'boolean'],
            'skill_ids' => ['nullable', 'array', 'max:' . self::MAX_SKILLS],
            'skill_ids.*' => ['integer', Rule::exists('skills', 'id')->where('user_id', $user->id)],
            'skills' => ['nullable', 'array', 'max:' . self::MAX_SKILLS],
            'skills.*' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * Проверенные поля вакансии без навыков.
     *
     * @return array<string, mixed>
     */
    protected function validatedJobAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = array_diff_key($validated, array_flip(['skills', 'skill_ids']));

        if (array_key_exists('is_favorite', $attributes)) {
            $attributes['is_favorite'] = $this->boolean('is_favorite');
        }

        return $attributes;
    }
}
