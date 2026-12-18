<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Catalog;

use App\Actions\Skill\GetUserSkillsAction;
use App\Data\SkillData;
use App\Http\Requests\Api\V1\ListSkillsRequest;
use App\Http\Resources\Api\V1\SkillResource;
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

#[Name('list-skills')]
#[Title('Навыки')]
#[Description('Получить весь справочник навыков (тегов) пользователя с числом вакансий (jobs_count)')]
#[IsReadOnly]
#[IsIdempotent]
final class ListSkillsTool extends EasyListTool
{
    public function __construct(private readonly GetUserSkillsAction $getSkills) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'filter_search' => $schema->string()->description('Подстрока в названии навыка (без учёта регистра)'),
            'sort' => $schema->string()->enum(['title', '-title'])->description('Сортировка по названию: title (по умолчанию) или -title'),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $arguments = $this->arguments($request);
        $query = array_filter([
            'filter' => isset($arguments['filter_search']) ? ['search' => $arguments['filter_search']] : null,
            'sort' => $arguments['sort'] ?? null,
        ], static fn (mixed $value): bool => $value !== null);

        $skillsRequest = $this->validatedRequest(ListSkillsRequest::class, $user, $query, 'GET');

        return $this->resourceList(
            $user,
            $this->getSkills->execute($user, $skillsRequest->toQueryData()),
            static fn (SkillData $skill): SkillResource => new SkillResource($skill),
        );
    }
}
