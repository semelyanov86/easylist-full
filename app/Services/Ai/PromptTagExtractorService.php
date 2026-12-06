<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiPromptClientContract;
use App\Contracts\AiTagExtractorContract;
use App\Enums\AiTask;
use App\Support\JsonExtractor;

final readonly class PromptTagExtractorService implements AiTagExtractorContract
{
    public function __construct(
        private AiPromptClientContract $client,
        private PromptRepository $prompts,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function extract(array $context): array
    {
        $content = $this->client->complete(
            task: AiTask::Tags,
            system: $this->prompts->prompt('tags'),
            user: $this->buildUser($context),
        );

        $decoded = JsonExtractor::decode($content);

        $tags = $decoded['tags'] ?? null;

        if (! is_array($tags)) {
            return [];
        }

        $skills = [];
        foreach ($tags as $tag) {
            if (is_string($tag) && $tag !== '') {
                $skills[] = $tag;
            }
        }

        return $skills;
    }

    /**
     * Сформировать пользовательское сообщение из контекста вакансии.
     *
     * @param  array{title: string, company_name: string, description: string|null, existing_tags: list<string>}  $context
     */
    private function buildUser(array $context): string
    {
        $existingTags = implode(', ', $context['existing_tags']);

        return "Title: {$context['title']}\nCompany: {$context['company_name']}\nDescription: {$context['description']}\nExisting tags: {$existingTags}";
    }
}
