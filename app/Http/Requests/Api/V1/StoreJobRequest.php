<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Создание вакансии через API: основные поля обязательны.
 */
final class StoreJobRequest extends JobWriteRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->jobRules(partial: false);
    }

    /**
     * @return array{
     *     title: string,
     *     company_name: string,
     *     job_status_id: int,
     *     job_category_id: int,
     *     description?: string|null,
     *     job_url?: string|null,
     *     resume_version_url?: string|null,
     *     salary?: int|null,
     *     location_city?: string|null,
     *     is_favorite?: bool,
     * }
     */
    public function jobAttributes(): array
    {
        /** @var array{title: string, company_name: string, job_status_id: int, job_category_id: int, description?: string|null, job_url?: string|null, resume_version_url?: string|null, salary?: int|null, location_city?: string|null, is_favorite?: bool} */
        return $this->validatedJobAttributes();
    }
}
