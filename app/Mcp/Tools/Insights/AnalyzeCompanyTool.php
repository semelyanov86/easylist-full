<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Insights;

use App\Actions\Ai\QueueCompanyAnalysisAction;
use App\Mcp\Tools\EasyListTool;
use App\Models\Job;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\JsonResponse;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('analyze-company')]
#[Title('Анализ компании (ИИ)')]
#[Description('Запустить ИИ-анализ компании (фоновый процесс, требует Premium). Результат появится в show-job с include=company-info через несколько минут')]
#[IsDestructive(false)]
#[IsOpenWorld]
final class AnalyzeCompanyTool extends EasyListTool
{
    public function __construct(private readonly QueueCompanyAnalysisAction $queueAnalysis) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'job_id' => $schema->integer()->description('ID вакансии')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $this->queueAnalysis->execute($user, $this->findOwned(Job::class, $request, 'job_id', $user));

        return $this->jsonApiNoContent();
    }
}
