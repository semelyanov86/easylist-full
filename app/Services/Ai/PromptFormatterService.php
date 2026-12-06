<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiFormatterContract;
use App\Contracts\AiPromptClientContract;
use App\Enums\AiTask;
use App\Exceptions\AiFormatterException;

final readonly class PromptFormatterService implements AiFormatterContract
{
    public function __construct(
        private AiPromptClientContract $client,
        private PromptRepository $prompts,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function format(string $text): string
    {
        $formatted = trim($this->client->complete(
            task: AiTask::Format,
            system: $this->prompts->prompt('format'),
            user: $text,
        ));

        if ($formatted === '') {
            throw AiFormatterException::requestFailed('Пустой ответ от сервиса');
        }

        return $formatted;
    }
}
