<?php

declare(strict_types=1);

namespace App\Http\Requests\SecurityKey;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Support\WebAuthn;
use Throwable;
use Webauthn\PublicKeyCredential;

/**
 * Базовый запрос с ответом WebAuthn-ключа из браузера (PublicKeyCredential в JSON).
 */
abstract class SecurityKeyCredentialRequest extends FormRequest
{
    private ?PublicKeyCredential $publicKeyCredential = null;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'credential' => ['required', 'array'],
            'credential.id' => ['required', 'string'],
            'credential.rawId' => ['required', 'string'],
            'credential.type' => ['required', 'string', 'in:public-key'],
            'credential.response' => ['required', 'array'],
        ];
    }

    public function credential(): PublicKeyCredential
    {
        if ($this->publicKeyCredential === null) {
            throw ValidationException::withMessages([
                'credential' => 'Некорректный ответ ключа безопасности.',
            ]);
        }

        return $this->publicKeyCredential;
    }

    /**
     * Достаёт из сессии сериализованные параметры церемонии (одноразово).
     */
    protected function pullSerializedOptions(string $sessionKey): string
    {
        $serialized = $this->session()->pull($sessionKey);

        if (! is_string($serialized) || $serialized === '') {
            throw ValidationException::withMessages([
                'credential' => 'Сессия проверки ключа истекла. Попробуйте ещё раз.',
            ]);
        }

        return $serialized;
    }

    protected function passedValidation(): void
    {
        try {
            $this->publicKeyCredential = WebAuthn::fromJson(
                json_encode($this->input('credential'), JSON_THROW_ON_ERROR),
                PublicKeyCredential::class,
            );
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'credential' => 'Некорректный ответ ключа безопасности.',
            ]);
        }
    }
}
