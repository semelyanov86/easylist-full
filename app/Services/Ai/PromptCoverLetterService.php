<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiCoverLetterContract;
use App\Contracts\AiPromptClientContract;
use App\Enums\AiTask;
use App\Exceptions\AiFormatterException;
use App\Support\JsonExtractor;

/**
 * Генерация сопроводительного письма по локальному шаблону.
 *
 * В отличие от skill-сервера, модель возвращает содержимое .tex напрямую,
 * без промежуточного файла.
 */
final readonly class PromptCoverLetterService implements AiCoverLetterContract
{
    public function __construct(
        private AiPromptClientContract $client,
        private PromptRepository $prompts,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function generate(string $prompt): string
    {
        $tex = JsonExtractor::stripFences($this->client->complete(
            task: AiTask::CoverLetter,
            system: $this->prompts->coverLetterPrompt(),
            user: $this->stripCommand($prompt),
        ));

        if (! str_contains($tex, '\documentclass')) {
            throw AiFormatterException::requestFailed(
                'Модель вернула некорректный LaTeX (нет \documentclass)'
            );
        }

        return $tex;
    }

    /**
     * Убрать ведущую slash-команду «/cover-letter-generator », оставшуюся
     * от формата skill-сервера (claude-провайдер использует её для маршрутизации).
     */
    private function stripCommand(string $prompt): string
    {
        return preg_replace('/^\/cover-letter-generator\s+/', '', $prompt, 1) ?? $prompt;
    }
}
