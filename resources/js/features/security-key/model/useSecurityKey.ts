import { jsonHeaders } from '@shared/lib/http';
import {
    assertionToJson,
    attestationToJson,
    type CreationOptionsJson,
    type RequestOptionsJson,
    toCreationOptions,
    toRequestOptions,
} from '@shared/lib/webauthn';
import { type Ref, ref } from 'vue';

import SecurityKeyChallengeController from '@/actions/App/Http/Controllers/Auth/SecurityKeyChallengeController';
import SecurityKeyController from '@/actions/App/Http/Controllers/Settings/SecurityKeyController';

export type UseSecurityKeyReturn = {
    loading: Ref<boolean>;
    error: Ref<string | null>;
    register: (name: string) => Promise<boolean>;
    remove: (securityKeyId: number) => Promise<boolean>;
    authenticate: () => Promise<string | null>;
};

type ErrorPayload = {
    message?: string;
    errors?: Record<string, string[]>;
};

/**
 * Достаёт понятное сообщение об ошибке из JSON-ответа Laravel.
 */
const readError = async (
    response: Response,
    fallback: string,
): Promise<string> => {
    if (response.status === 423) {
        return 'Подтверждение пароля истекло. Обновите страницу и подтвердите пароль.';
    }

    const data = (await response
        .json()
        .catch(() => null)) as ErrorPayload | null;
    const firstError = data?.errors
        ? Object.values(data.errors).flat()[0]
        : undefined;

    return firstError ?? data?.message ?? fallback;
};

const postJson = (url: string, body?: unknown): Promise<Response> =>
    fetch(url, {
        method: 'POST',
        headers: jsonHeaders(),
        credentials: 'same-origin',
        body: body === undefined ? undefined : JSON.stringify(body),
    });

const toErrorMessage = (e: unknown): string => {
    if (e instanceof DOMException && e.name === 'NotAllowedError') {
        return 'Операция отменена или время ожидания ключа истекло.';
    }

    if (e instanceof DOMException && e.name === 'InvalidStateError') {
        return 'Этот ключ уже зарегистрирован.';
    }

    return e instanceof Error ? e.message : 'Произошла неизвестная ошибка.';
};

/**
 * Аппаратные ключи безопасности (WebAuthn) как второй фактор:
 * регистрация и удаление в настройках, подтверждение входа после пароля.
 */
export const useSecurityKey = (): UseSecurityKeyReturn => {
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);

    const run = async <T>(
        operation: () => Promise<T>,
        failed: T,
    ): Promise<T> => {
        loading.value = true;
        error.value = null;

        try {
            return await operation();
        } catch (e) {
            error.value = toErrorMessage(e);

            return failed;
        } finally {
            loading.value = false;
        }
    };

    const register = (name: string): Promise<boolean> =>
        run(async () => {
            const optionsResponse = await postJson(
                SecurityKeyController.options.url(),
            );

            if (!optionsResponse.ok) {
                throw new Error(
                    await readError(
                        optionsResponse,
                        'Не удалось получить параметры регистрации.',
                    ),
                );
            }

            const { options } = (await optionsResponse.json()) as {
                options: CreationOptionsJson;
            };

            const credential = (await navigator.credentials.create({
                publicKey: toCreationOptions(options),
            })) as PublicKeyCredential | null;

            if (!credential) {
                throw new Error('Регистрация ключа отменена.');
            }

            const storeResponse = await postJson(
                SecurityKeyController.store.url(),
                { name, credential: attestationToJson(credential) },
            );

            if (!storeResponse.ok) {
                throw new Error(
                    await readError(
                        storeResponse,
                        'Не удалось сохранить ключ безопасности.',
                    ),
                );
            }

            return true;
        }, false);

    const remove = (securityKeyId: number): Promise<boolean> =>
        run(async () => {
            const response = await fetch(
                SecurityKeyController.destroy.url(securityKeyId),
                {
                    method: 'DELETE',
                    headers: jsonHeaders(),
                    credentials: 'same-origin',
                },
            );

            if (!response.ok) {
                throw new Error(
                    await readError(response, 'Не удалось удалить ключ.'),
                );
            }

            return true;
        }, false);

    /**
     * Подтверждение входа касанием ключа. Возвращает URL для перехода.
     */
    const authenticate = (): Promise<string | null> =>
        run<string | null>(async () => {
            const optionsResponse = await postJson(
                SecurityKeyChallengeController.options.url(),
            );

            if (!optionsResponse.ok) {
                throw new Error(
                    await readError(
                        optionsResponse,
                        'Не удалось получить параметры проверки ключа.',
                    ),
                );
            }

            const { options } = (await optionsResponse.json()) as {
                options: RequestOptionsJson;
            };

            const credential = (await navigator.credentials.get({
                publicKey: toRequestOptions(options),
            })) as PublicKeyCredential | null;

            if (!credential) {
                throw new Error('Проверка ключа отменена.');
            }

            const verifyResponse = await postJson(
                SecurityKeyChallengeController.verify.url(),
                { credential: assertionToJson(credential) },
            );

            if (!verifyResponse.ok) {
                throw new Error(
                    await readError(
                        verifyResponse,
                        'Не удалось подтвердить вход ключом.',
                    ),
                );
            }

            const { redirect } = (await verifyResponse.json()) as {
                redirect: string;
            };

            return redirect;
        }, null);

    return {
        loading,
        error,
        register,
        remove,
        authenticate,
    };
};
