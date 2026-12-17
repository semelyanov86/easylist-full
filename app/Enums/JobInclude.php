<?php

declare(strict_types=1);

namespace App\Enums;

use Closure;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Связи вакансии, которые клиент API может запросить через параметр include.
 */
enum JobInclude: string
{
    case Contacts = 'contacts';
    case Comments = 'comments';
    case Documents = 'documents';
    case Tasks = 'tasks';
    case CompanyInfo = 'company-info';
    case Skills = 'skills';
    case Status = 'status';
    case Category = 'category';

    /**
     * Список всех строковых значений.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Связи, которые есть у каждой вакансии и загружаются всегда.
     *
     * @return list<self>
     */
    public static function core(): array
    {
        return [self::Status, self::Category, self::Skills];
    }

    /**
     * Eager loading для связи с порядком, как на детальной странице вакансии.
     * Статус, категория и навыки загружаются всегда, данные компании — отдельным пакетным запросом.
     *
     * @return array<string, Closure>
     */
    public function eagerLoad(): array
    {
        return match ($this) {
            self::Contacts => ['contacts' => static fn (HasMany $query): HasMany => $query->latest()],
            self::Comments => ['comments' => static fn (HasMany $query): HasMany => $query->with('user:id,name')->latest()],
            self::Documents => ['documents' => static fn (HasMany $query): HasMany => $query->with('user:id,name')->latest()],
            self::Tasks => ['tasks' => static fn (HasMany $query): HasMany => $query->latest()],
            self::CompanyInfo, self::Skills, self::Status, self::Category => [],
        };
    }
}
