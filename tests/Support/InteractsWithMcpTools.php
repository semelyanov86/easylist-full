<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Mcp\Servers\EasyListServer;
use App\Models\User;
use Laravel\Mcp\Server\Testing\PendingTestResponse;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Transport\JsonRpcResponse;
use ReflectionProperty;

/**
 * Вызов инструментов EasyListServer от имени пользователя и разбор JSON:API-ответа.
 */
trait InteractsWithMcpTools
{
    /**
     * @param  class-string<Tool>  $tool
     * @param  array<string, mixed>  $arguments
     */
    protected function callTool(User $user, string $tool, array $arguments = []): TestResponse
    {
        return new PendingTestResponse($this->app, EasyListServer::class)
            ->actingAs($user)
            ->tool($tool, $arguments);
    }

    /**
     * Успешный ответ инструмента как массив (текст результата — JSON).
     *
     * @return array<string, mixed>
     */
    protected function toolDocument(TestResponse $response): array
    {
        $response->assertOk();

        $rpcResponse = new ReflectionProperty(TestResponse::class, 'response')->getValue($response);
        $this->assertInstanceOf(JsonRpcResponse::class, $rpcResponse);

        $text = data_get($rpcResponse->toArray(), 'result.content.0.text');
        $this->assertIsString($text);

        $document = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($document);

        /** @var array<string, mixed> $document */
        return $document;
    }
}
