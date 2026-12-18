<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\UserData;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Http\Traits\JsonApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;

final class UserController extends Controller
{
    use JsonApiResponses;

    /**
     * Просмотреть данные авторизованного пользователя.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->jsonApiSingle(new UserResource(UserData::fromModel($user))->toArray($request));
    }
}
