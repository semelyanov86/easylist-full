<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Поля сортировки списка вакансий в API (белый список).
 */
enum JobSortField: string
{
    case Status = 'status';
    case Title = 'title';
    case CompanyName = 'company_name';
    case LocationCity = 'location_city';
    case Salary = 'salary';
    case CreatedAt = 'created_at';
    case UpdatedAt = 'updated_at';

    /**
     * Колонка таблицы вакансий. Статус сортируется по пользовательскому порядку статусов отдельно.
     *
     * @return literal-string
     */
    public function column(): string
    {
        return match ($this) {
            self::Status => 'job_listings.job_status_id',
            self::Title => 'job_listings.title',
            self::CompanyName => 'job_listings.company_name',
            self::LocationCity => 'job_listings.location_city',
            self::Salary => 'job_listings.salary',
            self::CreatedAt => 'job_listings.created_at',
            self::UpdatedAt => 'job_listings.updated_at',
        };
    }

    /**
     * Поле допускает NULL: такие вакансии всегда идут в конце.
     */
    public function isNullable(): bool
    {
        return in_array($this, [self::Salary, self::LocationCity], true);
    }
}
