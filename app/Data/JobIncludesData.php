<?php

declare(strict_types=1);

namespace App\Data;

use App\Enums\JobInclude;
use Closure;
use Spatie\LaravelData\Data;

/**
 * Набор связей вакансии, которые попадают в relationships и included ответа API.
 */
final class JobIncludesData extends Data
{
    /**
     * @param  list<JobInclude>  $includes
     */
    public function __construct(
        public readonly array $includes = [],
    ) {}

    /**
     * Список вакансий: без include связи не включаются. Для совместимости любой непустой include
     * дополнительно включает статус, категорию и навыки, как раньше.
     *
     * @param  list<JobInclude>  $requested
     */
    public static function forList(array $requested): self
    {
        return $requested === [] ? new self() : self::withCore($requested);
    }

    /**
     * Одна вакансия (просмотр и ответы на запись): статус, категория и навыки включаются всегда.
     *
     * @param  list<JobInclude>  $requested
     */
    public static function forDetail(array $requested = []): self
    {
        return self::withCore($requested);
    }

    /**
     * @param  list<JobInclude>  $requested
     */
    private static function withCore(array $requested): self
    {
        $includes = [];

        foreach ([...JobInclude::core(), ...$requested] as $include) {
            $includes[$include->value] = $include;
        }

        return new self(array_values($includes));
    }

    public function has(JobInclude $include): bool
    {
        return in_array($include, $this->includes, true);
    }

    /**
     * Eager loading запрошенных связей с их сортировкой.
     *
     * @return array<string, Closure>
     */
    public function eagerLoads(): array
    {
        $eagerLoads = [];

        foreach ($this->includes as $include) {
            $eagerLoads = [...$eagerLoads, ...$include->eagerLoad()];
        }

        return $eagerLoads;
    }
}
