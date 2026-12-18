<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Jobs\AnalyzeCompanyJob;
use App\Models\Job;
use App\Models\User;

/**
 * Поставить в очередь AI-анализ компании вакансии (только Premium).
 */
final readonly class QueueCompanyAnalysisAction
{
    public const string PREMIUM_REQUIRED_MESSAGE = 'Данная функция доступна только для Premium аккаунтов';

    public function execute(User $user, Job $job): void
    {
        abort_if(! $user->is_premium, 403, self::PREMIUM_REQUIRED_MESSAGE);

        dispatch(new AnalyzeCompanyJob($job->id));
    }
}
