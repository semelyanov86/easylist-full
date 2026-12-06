<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\AiPromptClientContract;
use App\Enums\AiTask;

final readonly class FakeAiPromptClient implements AiPromptClientContract
{
    public function __construct(private string $response) {}

    public function complete(AiTask $task, string $system, string $user): string
    {
        return $this->response;
    }
}
