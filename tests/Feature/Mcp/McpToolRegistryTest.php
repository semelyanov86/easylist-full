<?php

declare(strict_types=1);

namespace Tests\Feature\Mcp;

use App\Http\Middleware\EnsureMcpAccessToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\UsesPassportKeys;
use Tests\TestCase;

/**
 * Набор инструментов /mcp совпадает со старым Node-сервером easylist-mcp (45 инструментов).
 */
final class McpToolRegistryTest extends TestCase
{
    use RefreshDatabase;
    use UsesPassportKeys;

    private const array READ_ONLY_TOOLS = [
        'get-me', 'list-jobs', 'show-job', 'list-job-categories', 'show-job-category', 'list-category-jobs',
        'list-job-statuses', 'list-skills', 'list-job-comments', 'list-job-documents', 'list-job-contacts',
        'list-pending-tasks', 'get-statistics', 'list-folders', 'show-folder', 'list-shopping-lists',
        'show-shopping-list', 'list-folder-shopping-lists', 'list-shopping-items', 'show-shopping-item',
        'list-shopping-list-items',
    ];

    private const array DESTRUCTIVE_TOOLS = [
        'delete-job', 'delete-job-contact', 'delete-folder', 'delete-shopping-list', 'delete-shopping-item',
        'delete-all-items',
    ];

    private const array WRITE_TOOLS = [
        'create-job', 'update-job', 'move-job-status', 'toggle-job-favorite', 'share-job', 'create-skill',
        'create-job-comment', 'create-job-contact', 'analyze-company', 'find-contacts', 'create-folder',
        'update-folder', 'create-shopping-list', 'update-shopping-list', 'send-shopping-list-email',
        'create-shopping-item', 'update-shopping-item', 'uncross-all-items',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->usePassportKeys();
    }

    public function test_tools_list_returns_all_45_tools_on_one_page(): void
    {
        // Проверка OAuth-токена и области mcp:use покрыта в McpOAuthTest.
        $this->withoutMiddleware(EnsureMcpAccessToken::class);

        $response = $this->actingAs(User::factory()->create(), 'api')->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-06-18',
        ])->assertOk();

        $this->assertNull($response->json('result.nextCursor'));

        /** @var list<array{name: string, annotations?: array<string, bool>}> $tools */
        $tools = $response->json('result.tools');
        $byName = array_column($tools, null, 'name');

        $expected = [...self::READ_ONLY_TOOLS, ...self::DESTRUCTIVE_TOOLS, ...self::WRITE_TOOLS];
        $this->assertCount(45, $expected);
        $this->assertEqualsCanonicalizing($expected, array_keys($byName));

        foreach (self::READ_ONLY_TOOLS as $name) {
            $this->assertTrue($byName[$name]['annotations']['readOnlyHint'] ?? false, $name . ' должен быть read-only');
        }

        foreach (self::DESTRUCTIVE_TOOLS as $name) {
            $this->assertTrue($byName[$name]['annotations']['destructiveHint'] ?? false, $name . ' должен быть destructive');
        }

        foreach (self::WRITE_TOOLS as $name) {
            $annotations = $byName[$name]['annotations'] ?? [];
            $this->assertFalse($annotations['readOnlyHint'] ?? false, $name . ' меняет данные');
            $this->assertFalse($annotations['destructiveHint'] ?? true, $name . ' не удаляет данные');
        }
    }
}
