<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Skill\FindOrCreateSkillAction;
use App\Actions\Skill\GetSkillDataAction;
use App\Actions\Skill\GetUserSkillsAction;
use App\Data\SkillData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ListSkillsRequest;
use App\Http\Requests\Api\V1\StoreSkillRequest;
use App\Http\Resources\Api\V1\SkillResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\User;
use Illuminate\Http\JsonResponse;

final class SkillController extends Controller
{
    use JsonApiResponses;

    /**
     * Весь справочник навыков пользователя с поиском и сортировкой по названию.
     */
    public function index(ListSkillsRequest $request, GetUserSkillsAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var list<array<string, mixed>> $data */
        $data = $action->execute($user, $request->toQueryData())->map(
            fn (SkillData $skill): array => new SkillResource($skill)->toArray($request),
        )->values()->all();

        return $this->jsonApiList($data);
    }

    /**
     * Найти навык по названию без учёта регистра или создать: 201 для нового, 200 для существующего.
     */
    public function store(
        StoreSkillRequest $request,
        FindOrCreateSkillAction $findOrCreate,
        GetSkillDataAction $getSkill,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $skill = $findOrCreate->execute($user, $request->title());
        $resource = new SkillResource($getSkill->execute($skill));

        return $this->jsonApiSingle($resource->toArray($request), status: $skill->wasRecentlyCreated ? 201 : 200);
    }
}
