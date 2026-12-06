<?php

declare(strict_types=1);

namespace App\Services\OpenAi;

use App\Contracts\AiPromptClientContract;
use App\Enums\AiTask;
use App\Exceptions\AiFormatterException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;

final readonly class OpenAiResponsesClient implements AiPromptClientContract
{
    public function complete(AiTask $task, string $system, string $user): string
    {
        $apiKey = Config::string('ai.openai.api_key');
        if (trim($apiKey) === '') {
            throw AiFormatterException::requestFailed('Не задан OPENAI_API_KEY');
        }

        $search = $task->requiresWebSearch();
        $payload = [
            'model' => Config::string('ai.openai.model'),
            'instructions' => $system,
            'input' => $user,
            'reasoning' => ['effort' => Config::string($search ? 'ai.openai.research_reasoning_effort' : 'ai.openai.reasoning_effort')],
            'store' => false,
        ];

        if ($search) {
            $payload['tools'] = [['type' => 'web_search']];
            $payload['tool_choice'] = 'required';
        }

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->withoutRedirecting()
                ->timeout(Config::integer('ai.openai.timeout'))
                ->post('https://api.openai.com/v1/responses', $payload);
        } catch (ConnectionException) {
            throw AiFormatterException::requestFailed('Не удалось соединиться с OpenAI');
        }

        if (! $response->successful()) {
            // Сообщение провайдера может содержать фрагмент ключа или пользовательского ввода.
            $code = $response->json('error.code');
            $reason = is_string($code) ? " ({$code})" : '';

            throw AiFormatterException::requestFailed("OpenAI HTTP {$response->status()}{$reason}");
        }

        return $this->finalText($response, $search);
    }

    private function finalText(Response $response, bool $search): string
    {
        $output = $response->json('output');
        if ($response->json('status') !== 'completed' || ! is_array($output)) {
            throw AiFormatterException::requestFailed('OpenAI не завершил ответ');
        }

        $parts = [];
        $searched = false;
        foreach ($output as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (($item['type'] ?? null) === 'web_search_call' && ($item['status'] ?? null) === 'completed') {
                $searched = true;
            }

            if (($item['type'] ?? null) !== 'message' || ($item['role'] ?? null) !== 'assistant'
                || ($item['phase'] ?? 'final_answer') !== 'final_answer' || ! is_array($item['content'] ?? null)) {
                continue;
            }

            foreach ($item['content'] as $part) {
                if (is_array($part) && ($part['type'] ?? null) === 'output_text' && is_string($part['text'] ?? null)) {
                    $parts[] = $part['text'];
                }
            }
        }

        if ($search && ! $searched) {
            throw AiFormatterException::requestFailed('OpenAI не выполнил веб-поиск');
        }

        $text = trim(implode('', $parts));
        if ($text === '') {
            throw AiFormatterException::requestFailed('OpenAI не вернул текст ответа');
        }

        return $text;
    }
}
