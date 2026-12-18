<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Catalog;

use App\Actions\Skill\FindOrCreateSkillAction;
use App\Actions\Skill\GetSkillDataAction;
use App\Http\Requests\Api\V1\StoreSkillRequest;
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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('create-skill')]
#[Title('Создать навык')]
#[Description('Создать навык (тег). Если навык с таким названием уже есть (без учёта регистра), возвращается существующий')]
#[IsDestructive(false)]
#[IsIdempotent]
final class CreateSkillTool extends EasyListTool
{
    public function __construct(
        private readonly FindOrCreateSkillAction $findOrCreateSkill,
        private readonly GetSkillDataAction $getSkill,
    ) {}

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('Название навыка (до 50 символов)')->required(),
        ];
    }

    protected function run(Request $request, User $user): JsonResponse
    {
        $skillRequest = $this->validatedRequest(StoreSkillRequest::class, $user, $this->arguments($request));
        $skill = $this->findOrCreateSkill->execute($user, $skillRequest->title());

        return $this->jsonApiSingle(new SkillResource($this->getSkill->execute($skill))->toArray($skillRequest));
    }
}
