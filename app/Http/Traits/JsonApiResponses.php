<?php

declare(strict_types=1);

namespace App\Http\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

/**
 * Трейт для формирования ответов в формате JSON:API.
 */
trait JsonApiResponses
{
    private const string CONTENT_TYPE = 'application/vnd.api+json';

    /**
     * Распарсить параметр include из запроса.
     *
     * @return list<string>
     */
    protected function parseIncludes(Request $request): array
    {
        $include = $request->query('include');

        return is_string($include) && $include !== '' ? explode(',', $include) : [];
    }

    /**
     * Проверить допустимость запрошенных include.
     *
     * @param  list<string>  $includes
     * @param  list<string>  $allowed
     */
    protected function validateIncludes(array $includes, array $allowed): void
    {
        $invalid = array_diff($includes, $allowed);

        if ($invalid !== []) {
            abort(400, 'Недопустимые include: ' . implode(', ', $invalid));
        }
    }

    /**
     * Ответ с одним ресурсом.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $included
     */
    protected function jsonApiSingle(array $data, array $included = [], int $status = 200): JsonResponse
    {
        $response = ['data' => $data];

        if ($included !== []) {
            $response['included'] = $this->uniqueIncluded($included);
        }

        return response()
            ->json($response, $status)
            ->header('Content-Type', self::CONTENT_TYPE);
    }

    /**
     * Ответ со списком ресурсов (без пагинации).
     *
     * @param  list<array<string, mixed>>  $data
     * @param  list<array<string, mixed>>  $included
     */
    protected function jsonApiList(array $data, array $included = []): JsonResponse
    {
        $response = ['data' => $data];

        if ($included !== []) {
            $response['included'] = $this->uniqueIncluded($included);
        }

        return response()
            ->json($response)
            ->header('Content-Type', self::CONTENT_TYPE);
    }

    /**
     * Ответ с пагинированным списком ресурсов.
     *
     * Ссылки пагинации сохраняют все query-параметры запроса (фильтры, сортировку, include)
     * и задают страницу через page[number] и page[size].
     *
     * @template TValue
     *
     * @param  LengthAwarePaginator<int, TValue>  $paginator
     * @param  list<array<string, mixed>>  $data
     * @param  list<array<string, mixed>>  $included
     */
    protected function jsonApiPaginated(
        Request $request,
        LengthAwarePaginator $paginator,
        array $data,
        array $included = [],
    ): JsonResponse {
        $response = ['data' => $data];

        if ($included !== []) {
            $response['included'] = $this->uniqueIncluded($included);
        }

        $response['meta'] = [
            'current_page' => $paginator->currentPage(),
            'from' => $paginator->firstItem(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'to' => $paginator->lastItem(),
            'total' => $paginator->total(),
        ];

        $currentPage = $paginator->currentPage();
        $pageSize = $paginator->perPage();

        $response['links'] = [
            'first' => $this->jsonApiPageUrl($request, 1, $pageSize),
            'last' => $this->jsonApiPageUrl($request, $paginator->lastPage(), $pageSize),
            'prev' => $currentPage > 1 ? $this->jsonApiPageUrl($request, $currentPage - 1, $pageSize) : null,
            'next' => $paginator->hasMorePages() ? $this->jsonApiPageUrl($request, $currentPage + 1, $pageSize) : null,
        ];

        return response()
            ->json($response)
            ->header('Content-Type', self::CONTENT_TYPE);
    }

    /**
     * Ответ 201 Created с ресурсом.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $included
     */
    protected function jsonApiCreated(array $data, array $included = []): JsonResponse
    {
        return $this->jsonApiSingle($data, $included, 201);
    }

    /**
     * Ответ 204 No Content.
     */
    protected function jsonApiNoContent(): JsonResponse
    {
        /** @var JsonResponse */
        return response()
            ->json(null, 204)
            ->header('Content-Type', self::CONTENT_TYPE);
    }

    /**
     * URL страницы списка: исходные query-параметры с заменённым page[number] и page[size].
     */
    private function jsonApiPageUrl(Request $request, int $pageNumber, int $pageSize): string
    {
        $query = $request->query->all();
        $query['page'] = ['number' => $pageNumber, 'size' => $pageSize];

        return $request->url() . '?' . Arr::query($query);
    }

    /**
     * Убрать повторяющиеся included-ресурсы (по type и id), сохранив порядок первого появления.
     *
     * @param  list<array<string, mixed>>  $included
     * @return list<array<string, mixed>>
     */
    private function uniqueIncluded(array $included): array
    {
        $unique = [];

        foreach ($included as $resource) {
            $type = $resource['type'] ?? '';
            $id = $resource['id'] ?? '';
            $key = (is_string($type) ? $type : '') . ':' . (is_scalar($id) ? (string) $id : '');
            $unique[$key] ??= $resource;
        }

        return array_values($unique);
    }
}
