<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Создание навыка. Пробелы по краям обрезаются до проверки (TrimStrings), пустое название недопустимо.
 */
final class StoreSkillRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:50'],
        ];
    }

    public function title(): string
    {
        return $this->string('title')->toString();
    }
}
