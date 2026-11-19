/**
 * Возвращает XSRF-токен Laravel из cookie (пустая строка, если cookie нет).
 */
export function getXsrfToken(): string {
    const token = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];

    return token ? decodeURIComponent(token) : '';
}

/**
 * Заголовки для JSON-запросов fetch к backend приложения (с CSRF-защитой).
 */
export function jsonHeaders(): Record<string, string> {
    return {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-XSRF-TOKEN': getXsrfToken(),
    };
}
