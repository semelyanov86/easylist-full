<?php

declare(strict_types=1);

namespace Tests\Support;

use CBOR\ByteStringObject;
use CBOR\MapItem;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * Программный аналог аппаратного ключа (YubiKey) для тестов WebAuthn.
 *
 * Генерирует настоящую пару ключей P-256, собирает attestation (формат "none")
 * и подписывает assertion так же, как это делает браузер с ключом, поэтому
 * ответы проходят полную проверку в web-auth/webauthn-lib.
 */
final class FakeSecurityKey
{
    private const int FLAG_USER_PRESENT = 0x01;

    private const int FLAG_ATTESTED_CREDENTIAL_DATA = 0x40;

    public readonly string $credentialId;

    private readonly OpenSSLAsymmetricKey $privateKey;

    private int $signCount = 0;

    public function __construct(
        private readonly string $origin = 'http://localhost',
    ) {
        $key = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ]);

        if ($key === false) {
            throw new RuntimeException('Не удалось сгенерировать EC-ключ для теста.');
        }

        $this->privateKey = $key;
        $this->credentialId = self::base64Url(random_bytes(32));
    }

    public static function base64Url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function fromBase64Url(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }

    /**
     * Ответ navigator.credentials.create() на параметры регистрации.
     *
     * @param  array<string, mixed>  $creationOptions
     * @return array<string, mixed>
     */
    public function attest(array $creationOptions): array
    {
        /** @var array{id: string} $relyingParty */
        $relyingParty = $creationOptions['rp'];
        /** @var string $challenge */
        $challenge = $creationOptions['challenge'];

        $rawCredentialId = self::fromBase64Url($this->credentialId);

        $authenticatorData = hash('sha256', $relyingParty['id'], true)
            . chr(self::FLAG_USER_PRESENT | self::FLAG_ATTESTED_CREDENTIAL_DATA)
            . pack('N', $this->signCount)
            . str_repeat("\0", 16)
            . pack('n', strlen($rawCredentialId))
            . $rawCredentialId
            . $this->cosePublicKey();

        $attestationObject = (string) MapObject::create()
            ->add(TextStringObject::create('fmt'), TextStringObject::create('none'))
            ->add(TextStringObject::create('attStmt'), MapObject::create())
            ->add(TextStringObject::create('authData'), ByteStringObject::create($authenticatorData));

        return [
            'id' => $this->credentialId,
            'rawId' => $this->credentialId,
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => self::base64Url($this->clientData('webauthn.create', $challenge)),
                'attestationObject' => self::base64Url($attestationObject),
                'transports' => ['usb'],
            ],
            'clientExtensionResults' => [],
        ];
    }

    /**
     * Ответ navigator.credentials.get() на параметры проверки (касание ключа).
     *
     * @param  array<string, mixed>  $requestOptions
     * @return array<string, mixed>
     */
    public function assert(array $requestOptions): array
    {
        /** @var string $relyingPartyId */
        $relyingPartyId = $requestOptions['rpId'];
        /** @var string $challenge */
        $challenge = $requestOptions['challenge'];

        $this->signCount++;

        $authenticatorData = hash('sha256', $relyingPartyId, true)
            . chr(self::FLAG_USER_PRESENT)
            . pack('N', $this->signCount);

        $clientDataJson = $this->clientData('webauthn.get', $challenge);

        $signature = '';
        openssl_sign(
            $authenticatorData . hash('sha256', $clientDataJson, true),
            $signature,
            $this->privateKey,
            OPENSSL_ALGO_SHA256,
        );

        /** @var string $signature */
        return [
            'id' => $this->credentialId,
            'rawId' => $this->credentialId,
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => self::base64Url($clientDataJson),
                'authenticatorData' => self::base64Url($authenticatorData),
                'signature' => self::base64Url($signature),
            ],
            'clientExtensionResults' => [],
        ];
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode([
            'type' => $type,
            'challenge' => $challenge,
            'origin' => $this->origin,
            'crossOrigin' => false,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Публичный ключ в формате COSE (EC2, ES256, P-256).
     */
    private function cosePublicKey(): string
    {
        $details = openssl_pkey_get_details($this->privateKey);

        if ($details === false) {
            throw new RuntimeException('Не удалось получить публичный ключ.');
        }

        /** @var array{ec: array{x: string, y: string}} $details */
        $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);

        return (string) MapObject::create([
            MapItem::create(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2)),
            MapItem::create(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7)),
            MapItem::create(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1)),
            MapItem::create(NegativeIntegerObject::create(-2), ByteStringObject::create($x)),
            MapItem::create(NegativeIntegerObject::create(-3), ByteStringObject::create($y)),
        ]);
    }
}
