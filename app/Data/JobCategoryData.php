<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\Currency;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

final class JobCategoryData extends Data
{
    /**
     * @param  int|Optional  $jobs_count  число вакансий, только если запрос его посчитал
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?string $description,
        public readonly Currency $currency,
        public readonly string $currency_symbol,
        public readonly int $order_column,
        public readonly int|Optional $jobs_count = new Optional(),
    ) {}
}
