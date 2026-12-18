<?php

declare(strict_types=1);

namespace App\Http\Controllers\OAuth;

use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;

/**
 * Динамическая регистрация OAuth-клиентов MCP (RFC 7591) без незашифрованных callback.
 *
 * Регистрация открыта для любых доменов, но по http код авторизации может уйти
 * только на этот же компьютер (localhost, 127.0.0.1, [::1]) — так работает Claude Code.
 * Внешний адрес должен быть https, иначе код и state можно перехватить по дороге.
 */
final class ClientRegistrationController extends OAuthRegisterController
{
    #[\Override]
    protected function isValidRedirectUri(string $value): bool
    {
        if (! parent::isValidRedirectUri($value)) {
            return false;
        }

        return parse_url($value, PHP_URL_SCHEME) !== 'http' || $this->isLocalhostUrl($value);
    }
}
