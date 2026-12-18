<?php

declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * RSA-ключи Passport для тестов: генерируются один раз на процесс и подставляются в конфиг.
 *
 * В CI файлов storage/oauth-*.key нет (они в .gitignore), поэтому ключи нужны в памяти.
 */
trait UsesPassportKeys
{
    /**
     * @var array{private: string, public: string}|null
     */
    private static ?array $passportKeys = null;

    /**
     * @return array{private: string, public: string}
     */
    private static function generatePassportKeys(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($key === false || ! openssl_pkey_export($key, $private)) {
            throw new RuntimeException('Не удалось сгенерировать RSA-ключ для Passport.');
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false || ! is_string($private)) {
            throw new RuntimeException('Не удалось получить публичный RSA-ключ для Passport.');
        }

        /** @var string $public */
        $public = $details['key'];

        return ['private' => $private, 'public' => $public];
    }

    protected function usePassportKeys(): void
    {
        self::$passportKeys ??= self::generatePassportKeys();

        config([
            'passport.private_key' => self::$passportKeys['private'],
            'passport.public_key' => self::$passportKeys['public'],
        ]);
    }
}
