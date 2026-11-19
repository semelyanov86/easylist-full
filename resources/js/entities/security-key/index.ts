/**
 * Аппаратный ключ безопасности (YubiKey и т.п.) — второй фактор входа.
 */
export type SecurityKey = {
    id: number;
    name: string;
    /** Модель ключа по AAGUID, если её удалось определить */
    authenticator: string | null;
    created_at: string | null;
    last_used_at: string | null;
};
