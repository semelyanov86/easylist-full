<?php

declare(strict_types=1);

namespace App\Mcp\Concerns;

use App\Data\JobListQueryData;
use App\Data\JobSortData;
use App\Enums\JobInclude;
use App\Enums\SkillsMatch;
use App\Http\Requests\Api\V1\JobWriteRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * Аргументы инструментов вакансий: плоские фильтры списка и поля записи.
 *
 * Описания совпадают со старым MCP-сервером; допустимые значения берутся из тех же
 * перечислений и констант, что проверяют Form Request REST API.
 */
trait JobArguments
{
    protected function includeDescription(): string
    {
        return 'Связи через запятую: ' . implode(', ', JobInclude::values());
    }

    /**
     * Фильтры, сортировка и пагинация, общие для list-jobs и list-category-jobs (фильтры объединяются через AND).
     *
     * @return array<string, Type>
     */
    protected function jobListSchema(JsonSchema $schema): array
    {
        return [
            'include' => $schema->string()->description(
                $this->includeDescription() . '. Любой непустой include добавляет в ответ статус, категорию и навыки каждой вакансии',
            ),
            'page_number' => $schema->integer()->min(1)->description('Номер страницы (по умолчанию 1)'),
            'page_size' => $schema->integer()->min(1)->description(
                sprintf('Размер страницы (1-%d, по умолчанию %d; больше %1$d — ограничивается)', JobListQueryData::MAX_PAGE_SIZE, JobListQueryData::DEFAULT_PAGE_SIZE),
            ),
            'sort' => $schema->string()->enum(JobSortData::allowedParameters())->description(
                'Сортировка; префикс «-» — по убыванию (по умолчанию -updated_at). status — в пользовательском порядке статусов; '
                . 'пустые salary и location_city всегда в конце',
            ),
            'filter_search' => $schema->string()->description('Подстрока в title, company_name или location_city (без учёта регистра)'),
            'filter_title' => $schema->string()->description('Подстрока в названии вакансии'),
            'filter_company_name' => $schema->string()->description('Подстрока в названии компании'),
            'filter_location_city' => $schema->string()->description('Подстрока в городе'),
            'filter_status_id' => $schema->integer()->description('ID статуса (см. list-job-statuses)'),
            'filter_is_favorite' => $schema->boolean()->description('true — только избранные, false — только не избранные'),
            'filter_date_from' => $schema->string()->description('Дата создания от, включительно (YYYY-MM-DD)'),
            'filter_date_to' => $schema->string()->description('Дата создания до, включительно (YYYY-MM-DD)'),
            'filter_skill_id' => $schema->integer()->description('ID навыка, который обязательно есть у вакансии (см. list-skills)'),
            'filter_skill_ids' => $schema->array()->items($schema->integer())->description(
                'ID навыков (до 100); режим совпадения задаёт filter_skills_match',
            ),
            'filter_skills_match' => $schema->string()->enum(SkillsMatch::values())->description(
                'Для filter_skill_ids: any — хотя бы один навык (по умолчанию), all — все навыки',
            ),
        ];
    }

    /**
     * Поля вакансии для записи. Навыки — либо skill_ids, либо skills, не оба сразу.
     *
     * @return array<string, Type>
     */
    protected function jobWriteSchema(JsonSchema $schema, bool $creating): array
    {
        $required = static fn (Type $type): Type => $creating ? $type->required() : $type;

        return [
            'title' => $required($schema->string()->description('Название вакансии')),
            'company_name' => $required($schema->string()->description('Название компании')),
            'job_status_id' => $required($schema->integer()->description('ID статуса (см. list-job-statuses)')),
            'job_category_id' => $required($schema->integer()->description('ID категории (см. list-job-categories)')),
            'description' => $schema->string()->description('Описание вакансии'),
            'job_url' => $schema->string()->description('URL вакансии'),
            'resume_version_url' => $schema->string()->description('Ссылка на версию резюме, отправленную на вакансию'),
            'salary' => $schema->integer()->description('Зарплата'),
            'location_city' => $schema->string()->description('Город'),
            'is_favorite' => $schema->boolean()->description('Избранная вакансия'),
            'skill_ids' => $schema->array()->items($schema->integer())->max(JobWriteRequest::MAX_SKILLS)->description(
                'ID существующих навыков (см. list-skills). Нельзя вместе со skills. Пустой массив удаляет все навыки',
            ),
            'skills' => $schema->array()->items($schema->string())->max(JobWriteRequest::MAX_SKILLS)->description(
                'Названия навыков (до 50 символов): существующие находятся без учёта регистра, новые создаются. '
                . 'Нельзя вместе со skill_ids. Пустой массив удаляет все навыки',
            ),
        ];
    }

    /**
     * Плоские аргументы списка → query-параметры ListJobsRequest (filter[...], page[...], sort, include).
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    protected function jobListQuery(array $arguments): array
    {
        $query = [];
        $filter = [];
        $page = [];

        foreach ($arguments as $key => $value) {
            if (str_starts_with($key, 'filter_')) {
                // ListJobsRequest проверяет is_favorite правилом in:1,0,true,false — нужна строка, а не bool.
                $filter[substr($key, strlen('filter_'))] = is_bool($value) ? ($value ? 'true' : 'false') : $value;
            } elseif (str_starts_with($key, 'page_')) {
                $page[substr($key, strlen('page_'))] = $value;
            } else {
                $query[$key] = $value;
            }
        }

        return array_filter(
            [...$query, 'filter' => $filter, 'page' => $page],
            static fn (mixed $value): bool => $value !== [],
        );
    }
}
