<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\OAuth\GetConnectedAppsQuery;
use App\Actions\OAuth\RevokeConnectedAppAction;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * «Настройки → Подключённые приложения»: OAuth-доступы MCP-клиентов и их отзыв.
 */
final class ConnectedAppController extends Controller
{
    public function index(Request $request, GetConnectedAppsQuery $getConnectedApps): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/ConnectedApps', [
            'apps' => $getConnectedApps->execute($user),
            'mcpUrl' => route('mcp'),
        ]);
    }

    public function destroy(Request $request, string $clientId, RevokeConnectedAppAction $revokeConnectedApp): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $revokeConnectedApp->execute($user, $clientId);

        return to_route('connected-apps.index');
    }
}
