<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MoveJobRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status_id' => ['required', 'integer:strict', 'exists:job_statuses,id'],
        ];
    }

    /**
     * ID нового статуса.
     */
    public function statusId(): int
    {
        return $this->integer('status_id');
    }

    /**
     * Строка из цифр ("5") — тот же ID; true и 2.0 нестрогое правило integer пропустило бы как 1 и 2.
     */
    #[\Override]
    protected function prepareForValidation(): void
    {
        $statusId = $this->input('status_id');

        if (is_string($statusId) && ctype_digit($statusId) && filter_var($statusId, FILTER_VALIDATE_INT) !== false) {
            $this->merge(['status_id' => (int) $statusId]);
        }
    }
}
