<?php

declare(strict_types=1);

namespace App\Http\Traits;

use App\Enums\JobInclude;
use Illuminate\Http\Request;

/**
 * Разбор параметра include для вакансий: список через запятую, неизвестное значение — ошибка 400.
 */
trait ParsesJobIncludes
{
    /**
     * @return list<JobInclude>
     */
    protected function parseJobIncludes(Request $request): array
    {
        $include = $request->query('include');

        if ($include === null || $include === '') {
            return [];
        }

        if (! is_string($include)) {
            abort(400, 'Параметр include должен быть строкой со списком связей через запятую.');
        }

        $includes = [];
        $invalid = [];

        foreach (explode(',', $include) as $value) {
            $value = trim($value);

            if ($value === '') {
                continue;
            }

            $jobInclude = JobInclude::tryFrom($value);

            if ($jobInclude === null) {
                $invalid[] = $value;

                continue;
            }

            $includes[$jobInclude->value] = $jobInclude;
        }

        if ($invalid !== []) {
            abort(400, sprintf(
                'Недопустимые include: %s. Допустимые значения: %s',
                implode(', ', $invalid),
                implode(', ', JobInclude::values()),
            ));
        }

        return array_values($includes);
    }
}
