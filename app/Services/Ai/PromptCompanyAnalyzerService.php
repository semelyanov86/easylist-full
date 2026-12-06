<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiCompanyAnalyzerContract;
use App\Contracts\AiPromptClientContract;
use App\Enums\AiTask;
use App\Support\JsonExtractor;

final readonly class PromptCompanyAnalyzerService implements AiCompanyAnalyzerContract
{
    public function __construct(
        private AiPromptClientContract $client,
        private PromptRepository $prompts,
    ) {}

    /**
     * {@inheritDoc}
     */
    public function analyze(string $companyName, ?string $city): array
    {
        $location = $city !== null && $city !== '' ? ", {$city}" : '';

        $content = $this->client->complete(
            task: AiTask::Company,
            system: $this->prompts->prompt('company'),
            user: "Компания: {$companyName}{$location}",
        );

        /** @var array<string, mixed> $decoded */
        $decoded = JsonExtractor::decode($content);

        return $decoded;
    }
}
