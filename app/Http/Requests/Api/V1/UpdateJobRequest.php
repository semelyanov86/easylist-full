<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Обновление вакансии через API.
 *
 * PUT — полное обновление: основные поля (title, company_name, job_status_id, job_category_id) обязательны.
 * PATCH — частичное: меняются только переданные поля. Непереданные необязательные поля не меняются в обоих случаях.
 */
final class UpdateJobRequest extends JobWriteRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->jobRules(partial: $this->isMethod('PATCH'));
    }

    /**
     * @return array{
     *     title?: string,
     *     company_name?: string,
     *     job_status_id?: int,
     *     job_category_id?: int,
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
        /** @var array{title?: string, company_name?: string, job_status_id?: int, job_category_id?: int, description?: string|null, job_url?: string|null, resume_version_url?: string|null, salary?: int|null, location_city?: string|null, is_favorite?: bool} */
        return $this->validatedJobAttributes();
    }
}
