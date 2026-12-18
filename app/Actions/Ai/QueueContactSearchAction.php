<?php

declare(strict_types=1);

namespace App\Actions\Ai;

use App\Jobs\FindContactsJob;
use App\Models\Job;
use App\Models\User;

/**
 * Поставить в очередь AI-поиск контактов для вакансии (только Premium).
 */
final readonly class QueueContactSearchAction
{
    public function execute(User $user, Job $job): void
    {
        abort_if(! $user->is_premium, 403, QueueCompanyAnalysisAction::PREMIUM_REQUIRED_MESSAGE);

        dispatch(new FindContactsJob($user->id, $job->id));
    }
}
