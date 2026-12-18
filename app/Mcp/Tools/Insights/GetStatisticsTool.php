<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Insights;

use App\Http\Responses\Api\V1\StatisticsResponses;
use App\Mcp\Tools\EasyListTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get-statistics')]
#[Title('Статистика')]
#[Description('Получить статистику дашборда: активности, задачи, избранные вакансии, воронка, навыки')]
#[IsReadOnly]
#[IsIdempotent]
final class GetStatisticsTool extends EasyListTool
{
    public function __construct(private readonly StatisticsResponses $responses) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'funnel_category_id' => $schema->integer()->description('Фильтр воронки по категории вакансий (см. list-job-categories)'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        // Как в REST: некорректное или нулевое значение означает воронку по всем вакансиям.
        return $this->responses->summary($user, $this->queryRequest($user, $this->arguments($request))->integer('funnel_category_id') ?: null);
    }
}
