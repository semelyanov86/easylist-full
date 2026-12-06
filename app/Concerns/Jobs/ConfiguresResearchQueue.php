<?php

declare(strict_types=1);

namespace App\Concerns\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Support\Facades\Config;

trait ConfiguresResearchQueue
{
    use Batchable;

    public ?int $timeout = null;

    public ?int $tries = null;

    private function configureResearchQueue(): void
    {
        if (config('ai.provider') === 'openai') {
            $this->timeout = Config::integer('ai.openai.timeout') + 15;
            $this->tries = 1;
        }
    }
}
