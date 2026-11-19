/**
 * Конвертация данных WebAuthn между JSON сервера (Base64URL) и браузерным API
 * (ArrayBuffer). Формат сервера — WebAuthn::toBrowserArray() из laravel/passkeys.
 */

type CredentialDescriptorJson = {
    id: string;
    type: PublicKeyCredentialType;
    transports?: AuthenticatorTransport[];
};

export type CreationOptionsJson = Omit<
    PublicKeyCredentialCreationOptions,
    'challenge' | 'user' | 'excludeCredentials'
> & {
    challenge: string;
    user: Omit<PublicKeyCredentialUserEntity, 'id'> & { id: string };
    excludeCredentials?: CredentialDescriptorJson[];
};

export type RequestOptionsJson = Omit<
    PublicKeyCredentialRequestOptions,
    'challenge' | 'allowCredentials'
> & {
    challenge: string;
    allowCredentials?: CredentialDescriptorJson[];
};

export function base64UrlToBuffer(base64url: string): ArrayBuffer {
    const base64 = base64url.replace(/-/g, '+').replace(/_/g, '/');
    const padded = base64.padEnd(
        base64.length + ((4 - (base64.length % 4)) % 4),
        '=',
    );
    const binary = atob(padded);
    const bytes = new Uint8Array(binary.length);

    for (let i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }

    return bytes.buffer;
}

export function bufferToBase64Url(buffer: ArrayBuffer): string {
    const bytes = new Uint8Array(buffer);
    let binary = '';

    for (const byte of bytes) {
        binary += String.fromCharCode(byte);
    }

    return btoa(binary)
        .replace(/\+/g, '-')
        .replace(/\//g, '_')
        .replace(/=+$/, '');
}

const toDescriptor = (
    descriptor: CredentialDescriptorJson,
): PublicKeyCredentialDescriptor => ({
    ...descriptor,
    id: base64UrlToBuffer(descriptor.id),
});

export function toCreationOptions(
    options: CreationOptionsJson,
): PublicKeyCredentialCreationOptions {
    return {
        ...options,
        challenge: base64UrlToBuffer(options.challenge),
        user: { ...options.user, id: base64UrlToBuffer(options.user.id) },
        excludeCredentials: options.excludeCredentials?.map(toDescriptor),
    };
}

export function toRequestOptions(
    options: RequestOptionsJson,
): PublicKeyCredentialRequestOptions {
    return {
        ...options,
        challenge: base64UrlToBuffer(options.challenge),
        allowCredentials: options.allowCredentials?.map(toDescriptor),
    };
}

/**
 * Ответ ключа при регистрации (navigator.credentials.create) в JSON для сервера.
 */
export function attestationToJson(
    credential: PublicKeyCredential,
): Record<string, unknown> {
    const response = credential.response as AuthenticatorAttestationResponse;

    return {
        id: credential.id,
        rawId: bufferToBase64Url(credential.rawId),
        type: credential.type,
        response: {
            clientDataJSON: bufferToBase64Url(response.clientDataJSON),
            attestationObject: bufferToBase64Url(response.attestationObject),
            transports: response.getTransports?.() ?? [],
        },
        clientExtensionResults: credential.getClientExtensionResults(),
    };
}

/**
 * Ответ ключа при проверке (navigator.credentials.get) в JSON для сервера.
 */
export function assertionToJson(
    credential: PublicKeyCredential,
): Record<string, unknown> {
    const response = credential.response as AuthenticatorAssertionResponse;

    return {
        id: credential.id,
        rawId: bufferToBase64Url(credential.rawId),
        type: credential.type,
        response: {
            clientDataJSON: bufferToBase64Url(response.clientDataJSON),
            authenticatorData: bufferToBase64Url(response.authenticatorData),
            signature: bufferToBase64Url(response.signature),
            ...(response.userHandle
                ? { userHandle: bufferToBase64Url(response.userHandle) }
                : {}),
        },
        clientExtensionResults: credential.getClientExtensionResults(),
    };
}
