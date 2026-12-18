<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureMcpAccessToken;
use App\Mcp\Servers\EasyListServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

// OAuth discovery (RFC 9728 / RFC 8414) и динамическая регистрация клиентов (RFC 7591).
Route::middleware('throttle:oauth')->group(function (): void {
    Mcp::oauthRoutes();
});

// MCP (Streamable HTTP) только по OAuth-токену Passport с областью mcp:use.
Mcp::web('/mcp', EasyListServer::class)
    ->middleware(['auth:api', EnsureMcpAccessToken::class, 'throttle:mcp'])
    ->name('mcp');
