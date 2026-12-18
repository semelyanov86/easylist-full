<?php

declare(strict_types=1);

namespace App\Http\Responses\Api\V1;

use App\Actions\Dashboard\GetDashboardActivityAction;
use App\Actions\Dashboard\GetDashboardFavoriteJobsAction;
use App\Actions\Dashboard\GetDashboardJobFunnelAction;
use App\Actions\Dashboard\GetDashboardPendingTasksAction;
use App\Actions\Dashboard\GetDashboardRecentJobsAction;
use App\Actions\Dashboard\GetDashboardResponseDynamicsAction;
use App\Actions\Dashboard\GetDashboardSkillsDemandAction;
use App\Http\Traits\JsonApiResponses;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * JSON:API-ответ со статистикой дашборда — общий для REST API и MCP-инструментов.
 */
final readonly class StatisticsResponses
{
    use JsonApiResponses;

    public function __construct(
        private GetDashboardActivityAction $getActivity,
        private GetDashboardPendingTasksAction $getPendingTasks,
        private GetDashboardJobFunnelAction $getJobFunnel,
        private GetDashboardFavoriteJobsAction $getFavoriteJobs,
        private GetDashboardRecentJobsAction $getRecentJobs,
        private GetDashboardSkillsDemandAction $getSkillsDemand,
        private GetDashboardResponseDynamicsAction $getResponseDynamics,
    ) {}

    /**
     * Сводка дашборда; воронка — по всем вакансиям или по одной категории.
     */
    public function summary(User $user, ?int $funnelCategoryId): JsonResponse
    {
        /** @var list<array<string, mixed>> $recentActivities */
        $recentActivities = array_map(
            fn ($item): array => $item->toArray(),
            $this->getActivity->execute($user),
        );

        /** @var list<array<string, mixed>> $pendingTasks */
        $pendingTasks = array_map(
            fn ($item): array => $item->toArray(),
            $this->getPendingTasks->execute($user),
        );

        /** @var list<array<string, mixed>> $favoriteJobs */
        $favoriteJobs = array_map(
            fn ($item): array => $item->toArray(),
            $this->getFavoriteJobs->execute($user),
        );

        /** @var list<array<string, mixed>> $recentJobs */
        $recentJobs = array_map(
            fn ($item): array => $item->toArray(),
            $this->getRecentJobs->execute($user),
        );

        /** @var list<array<string, mixed>> $skillsDemand */
        $skillsDemand = array_map(
            fn ($item): array => $item->toArray(),
            $this->getSkillsDemand->execute($user),
        );

        /** @var list<array<string, mixed>> $responseDynamics */
        $responseDynamics = array_map(
            fn ($item): array => $item->toArray(),
            $this->getResponseDynamics->execute($user),
        );

        /** @var list<array<string, mixed>> $jobFunnel */
        $jobFunnel = $this->getJobFunnel->execute($user, $funnelCategoryId)
            ->map(fn ($item): array => $item->toArray())
            ->values()
            ->all();

        return $this->jsonApiSingle([
            'type' => 'statistics',
            'id' => (string) $user->id,
            'attributes' => [
                'recent_activities' => $recentActivities,
                'pending_tasks' => $pendingTasks,
                'favorite_jobs' => $favoriteJobs,
                'recent_jobs' => $recentJobs,
                'skills_demand' => $skillsDemand,
                'response_dynamics' => $responseDynamics,
                'job_funnel' => $jobFunnel,
            ],
        ]);
    }
}
