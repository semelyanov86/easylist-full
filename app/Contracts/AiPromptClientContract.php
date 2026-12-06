<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\AiTask;
use App\Exceptions\AiFormatterException;

interface AiPromptClientContract
{
    /**
     * @throws AiFormatterException
     */
    public function complete(AiTask $task, string $system, string $user): string;
}
