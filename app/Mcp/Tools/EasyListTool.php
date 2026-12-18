<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Http\Resources\Api\V1\BaseJsonApiResource;
use App\Http\Traits\JsonApiResponses;
use App\Models\Folder;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\ShoppingItem;
use App\Models\ShoppingList;
use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Базовый инструмент EasyList: тонкая обёртка над теми же Form Request, Actions и
 * JSON:API-ответами, что и REST API (/api/v1).
 *
 * Аргументы инструмента — плоские поля из его schema(); проверка владельца и Premium
 * такие же, как в REST: чужие данные — 403, несуществующие — 404. Ошибки возвращаются
 * как результат MCP с isError, чтобы ИИ мог исправить вызов.
 *
 * Инструмент не хранит состояния между вызовами (Octane): пользователь и аргументы
 * приходят в handle(), Actions — через конструктор (laravel/mcp создаёт инструменты на каждый запрос).
 */
abstract class EasyListTool extends Tool
{
    use JsonApiResponses;

    /**
     * Ошибки валидации, «не найдено» и «нет доступа» (в том числе abort() внутри Actions)
     * превращаются в результат MCP с isError; прочие исключения обрабатывает laravel/mcp.
     *
     * @throws AuthenticationException
     */
    final public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AuthenticationException('Требуется вход в EasyList.');
        }

        Log::info('MCP: вызов инструмента', ['tool' => $this->name(), 'user_id' => $user->id]);

        try {
            return $this->toolResponse($this->run($request, $user));
        } catch (ValidationException $exception) {
            return $this->validationError($exception);
        } catch (ModelNotFoundException) {
            return Response::error('Не найдено: объекта с таким ID нет.');
        } catch (HttpExceptionInterface $exception) {
            return Response::error($this->httpErrorMessage($exception));
        }
    }

    /**
     * Найти модель по ID из аргумента: неверный ID — ошибка валидации, отсутствующая модель — 404.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @return TModel
     *
     * @throws ValidationException
     */
    protected function findModel(string $class, Request $request, string $argument): Model
    {
        /** @var array<string, int> $validated */
        $validated = Validator::make(
            [$argument => $this->arguments($request)[$argument] ?? null],
            [$argument => ['required', 'integer:strict', 'min:1']],
        )->validate();

        return $class::query()->findOrFail($validated[$argument]);
    }

    /**
     * Найти модель по ID из аргумента и проверить владельца, как REST: нет — 404, чужая — 403.
     *
     * @template TModel of Job|JobCategory|Folder|ShoppingList|ShoppingItem
     *
     * @param  class-string<TModel>  $class
     * @return TModel
     *
     * @throws ValidationException
     */
    protected function findOwned(string $class, Request $request, string $argument, User $user): Model
    {
        $model = $this->findModel($class, $request, $argument);
        $this->authorizeOwner($user, $model);

        return $model;
    }

    /**
     * Та же проверка владельца, что в REST-контроллерах: чужой объект — 403.
     */
    protected function authorizeOwner(User $user, Job|JobCategory|Folder|ShoppingList|ShoppingItem $model): void
    {
        abort_if($model->user_id !== $user->id, 403);
    }

    /**
     * Аргументы инструмента из его схемы для передачи в Form Request.
     *
     * Как в старом MCP-сервере, null означает «поле не передано». Строки обрезаются,
     * а пустая строка становится null, в том числе внутри массивов, — как в HTTP-стеке
     * Laravel (TrimStrings и ConvertEmptyStringsToNull), поэтому "" очищает необязательное поле.
     *
     * laravel/mcp не проверяет аргументы по схеме, а правило integer в Form Request
     * пропускает true и 2.0. Поэтому целые числа здесь проверяются строго; строка из цифр
     * приводится к int, ведь JSON:API отдаёт ID строками.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    protected function arguments(Request $request, string ...$except): array
    {
        $definitions = [];
        foreach ($this->schema(new JsonSchemaTypeFactory()) as $name => $type) {
            if ($type instanceof Type && ! in_array($name, $except, true)) {
                $definitions[$name] = $type->toArray();
            }
        }

        $arguments = [];
        $rules = [];

        foreach ($definitions as $name => $definition) {
            $value = $request->get($name);

            if ($value === null) {
                continue;
            }

            $arguments[$name] = $this->normalize($value, $definition);

            if ($this->hasType($definition, 'integer')) {
                $rules[$name] = ['nullable', 'integer:strict'];
            } elseif ($this->hasType($definition, 'array') && $this->hasType($this->items($definition), 'integer')) {
                $rules[$name . '.*'] = ['integer:strict'];
            }
        }

        Validator::make($arguments, $rules)->validate();

        return $arguments;
    }

    /**
     * Проверить аргументы существующим Form Request REST API, не трогая текущий HTTP-запрос.
     *
     * @template TRequest of FormRequest
     *
     * @param  class-string<TRequest>  $class
     * @param  array<string, mixed>  $input
     * @return TRequest
     *
     * @throws ValidationException
     */
    protected function validatedRequest(string $class, User $user, array $input, string $method = 'POST'): FormRequest
    {
        $container = Container::getInstance();

        $request = $class::create('/', $method, $input);
        $request->setContainer($container);
        $request->setRedirector($container->make(Redirector::class));
        $request->setUserResolver(static fn (): User => $user);
        $request->validateResolved();

        return $request;
    }

    /**
     * Локальный GET-запрос с query-параметрами (include) для общих JSON:API-ответов.
     *
     * @param  array<string, mixed>  $query
     */
    protected function queryRequest(User $user, array $query = []): HttpRequest
    {
        $request = HttpRequest::create('/', 'GET', $query);
        $request->setUserResolver(static fn (): User => $user);

        return $request;
    }

    /**
     * JSON:API-список из DTO через ресурс REST API.
     *
     * @template TData
     *
     * @param  iterable<TData>  $items
     * @param  Closure(TData): BaseJsonApiResource  $resource
     */
    protected function resourceList(User $user, iterable $items, Closure $resource): JsonResponse
    {
        $request = $this->queryRequest($user);
        $data = [];

        foreach ($items as $item) {
            $data[] = $resource($item)->toArray($request);
        }

        return $this->jsonApiList($data);
    }

    /**
     * Тело JSON:API, которое ждут Form Request списков покупок, папок и позиций.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{data: array{type: string, attributes: array<string, mixed>, id?: string}}
     */
    protected function jsonApiBody(string $type, array $attributes, ?Model $model = null): array
    {
        $data = ['type' => $type, 'attributes' => $attributes];

        if ($model instanceof Model) {
            /** @var int $key */
            $key = $model->getKey();
            $data['id'] = (string) $key;
        }

        return ['data' => $data];
    }

    /**
     * Выполнить инструмент: тот же путь, что у REST-контроллера, — проверка аргументов,
     * владельца, Action/Query и JSON:API-ответ.
     */
    abstract protected function run(Request $request, User $user): JsonResponse;

    private function toolResponse(JsonResponse $response): Response
    {
        if ($response->getStatusCode() === 204) {
            return Response::json(['success' => true]);
        }

        /** @var array<string, mixed> $document */
        $document = $response->getData(true);

        // Ссылки пагинации ведут на REST API; страницы в MCP задаются page_number и page_size.
        unset($document['links']);

        return Response::json($document);
    }

    private function validationError(ValidationException $exception): Response
    {
        $errors = [];

        foreach ($exception->validator->errors()->getMessages() as $key => $messages) {
            // В тексте Laravel показывает поле как «data.attributes.name» или «page.size»: оставляем имя аргумента.
            $errors[$this->argumentName($key)] = str_replace(['data.attributes.', 'filter.', 'page.'], ['', 'filter ', 'page '], $messages);
        }

        return Response::error((string) json_encode([
            'message' => 'Ошибка валидации аргументов.',
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Имя поля REST-запроса → имя аргумента инструмента.
     */
    private function argumentName(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'data.attributes.') => substr($key, strlen('data.attributes.')),
            str_starts_with($key, 'filter.') => 'filter_' . substr($key, strlen('filter.')),
            str_starts_with($key, 'page.') => 'page_' . substr($key, strlen('page.')),
            default => $key,
        };
    }

    private function httpErrorMessage(HttpExceptionInterface $exception): string
    {
        $message = $exception->getMessage();

        return match ($exception->getStatusCode()) {
            403 => $message !== '' ? $message : 'Доступ запрещён: объект принадлежит другому пользователю.',
            404 => 'Не найдено: объекта с таким ID нет.',
            default => $message !== '' ? $message : 'Запрос не выполнен (HTTP ' . $exception->getStatusCode() . ').',
        };
    }

    /**
     * Обрезать строки ("" → null) и привести строку из цифр к int там, где схема ждёт целое;
     * массивы обрабатываются поэлементно, null внутри массива остаётся и не пройдёт проверку.
     *
     * @param  array<string, mixed>  $definition
     */
    private function normalize(mixed $value, array $definition): mixed
    {
        if (is_array($value)) {
            $items = $this->items($definition);

            return array_map(fn (mixed $item): mixed => $this->normalize($item, $items), $value);
        }

        if (! is_string($value)) {
            return $value;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $integer = $this->hasType($definition, 'integer') && ctype_digit($value)
            ? filter_var($value, FILTER_VALIDATE_INT)
            : false;

        // Число вне диапазона int остаётся строкой и не пройдёт проверку integer:strict.
        return $integer === false ? $value : $integer;
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function hasType(array $definition, string $type): bool
    {
        $types = $definition['type'] ?? [];

        return is_array($types) ? in_array($type, $types, true) : $types === $type;
    }

    /**
     * Схема элементов массива.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    private function items(array $definition): array
    {
        /** @var array<string, mixed> $items */
        $items = is_array($definition['items'] ?? null) ? $definition['items'] : [];

        return $items;
    }
}
