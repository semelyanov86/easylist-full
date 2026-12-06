<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Ai\AnalyzeCompanyAction;
use App\Exceptions\AiFormatterException;
use App\Enums\AiTask;
use App\Services\Ai\ResearchBatches;
use App\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Models\User;

final class AiCompanyAnalyzerController extends Controller
{
    /**
     * Запустить ИИ-анализ компании для вакансии.
     */
    public function __invoke(Request $request, Job $job, AnalyzeCompanyAction $action, ResearchBatches $research): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($job->user_id !== $user->id) {
            abort(403);
        }

        if (! $user->is_premium) {
            abort(403, 'Данная функция доступна только для Premium аккаунтов');
        }

        if (config('ai.provider') === 'openai') {
            $research->start($job, AiTask::Company);

            return back();
        }

        try {
            $action->execute($job);

            return back();
        } catch (AiFormatterException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
