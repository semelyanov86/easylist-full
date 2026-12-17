<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Поиск по подстроке через LIKE с экранированием спецсимволов пользовательского ввода.
 *
 * Символы %, _ и ! из ввода ищутся буквально (ESCAPE '!' одинаково работает в MySQL, SQLite и PostgreSQL).
 * Регистр учитывается по правилам сравнения СУБД: в MySQL (utf8mb4_unicode_ci) поиск регистронезависим,
 * в PostgreSQL используется ILIKE, SQLite не различает регистр только для ASCII.
 */
final class LikeSearch
{
    private const string ESCAPE_CHAR = '!';

    /**
     * Шаблон "содержит подстроку" с экранированными спецсимволами.
     */
    public static function containsPattern(string $term): string
    {
        $escaped = str_replace(
            [self::ESCAPE_CHAR, '%', '_'],
            [self::ESCAPE_CHAR . self::ESCAPE_CHAR, self::ESCAPE_CHAR . '%', self::ESCAPE_CHAR . '_'],
            $term,
        );

        return '%' . $escaped . '%';
    }

    /**
     * Добавить условие "колонка содержит подстроку". Имя колонки — константа в коде, не пользовательский ввод.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $column
     */
    public static function whereContains(Builder $query, string $column, string $term, string $boolean = 'and'): void
    {
        $operator = $query->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query->whereRaw(
            "{$column} {$operator} ? escape '" . self::ESCAPE_CHAR . "'",
            [self::containsPattern($term)],
            $boolean,
        );
    }
}
