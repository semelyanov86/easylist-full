<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiContactFinderContract;
use App\Contracts\AiPromptClientContract;
use App\Enums\AiTask;
use App\Support\JsonExtractor;

final readonly class PromptContactFinderService implements AiContactFinderContract
{
    public function __construct(
        private AiPromptClientContract $client,
        private PromptRepository $prompts,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function find(string $companyName, ?string $city): array
    {
        $location = $city !== null && $city !== '' ? ", {$city}" : '';

        $content = $this->client->complete(
            task: AiTask::Contacts,
            system: $this->prompts->prompt('contacts'),
            user: "Компания: {$companyName}{$location}",
        );

        $decoded = JsonExtractor::decode($content);

        $contacts = $decoded['contacts'] ?? null;

        if (is_array($contacts)) {
            return array_values($contacts);
        }

        // Модель могла вернуть «голый» массив контактов без обёртки.
        if (array_is_list($decoded)) {
            return $decoded;
        }

        return [];
    }
}
