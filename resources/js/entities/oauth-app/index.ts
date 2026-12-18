/**
 * Запрос доступа OAuth-клиента (MCP) — данные экрана согласия.
 */
export type OAuthConsent = {
    client_id: string;
    client_name: string;
    /** Адрес, куда вернётся код авторизации */
    redirect_uri: string;
    /** Хост адреса возврата (с портом) — главный признак для защиты от фишинга */
    redirect_host: string;
    /** Описания запрошенных прав */
    scopes: string[];
    user_name: string;
    user_email: string;
    auth_token: string;
    state: string | null;
};

/**
 * Подключённое приложение: OAuth-клиент с действующим доступом к аккаунту.
 */
export type ConnectedApp = {
    client_id: string;
    name: string;
    /** Хост адреса возврата клиента, если он один */
    redirect_host: string | null;
    granted_at: string | null;
    last_used_at: string | null;
};
