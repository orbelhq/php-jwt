<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use Firebase\JWT\JWT;
use OpenSSLAsymmetricKey;
use RuntimeException;

/** A key of the company: it signs the tokens, and everybody can read its public part. */
final readonly class PlayedKey
{
    private const array OPENSSL_CURVES = ['P-256' => 'prime256v1', 'P-384' => 'secp384r1'];

    /** RFC 7518, section 6.2.1.2: a coordinate always has this number of bytes, and OpenSSL removes its first zeros. */
    private const array COORDINATE_BYTES = ['P-256' => 32, 'P-384' => 48];

    private OpenSSLAsymmetricKey $key;

    /** @param string $curve such as `P-256`, empty for RSA */
    public function __construct(
        public string $name = 'key-1',
        public string $algorithm = 'RS256',
        private string $curve = '',
    ) {
        $key = openssl_pkey_new($curve === ''
            ? ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]
            : ['curve_name' => self::OPENSSL_CURVES[$curve] ?? '', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $this->key = $key === false ? throw new RuntimeException('OpenSSL made no key.') : $key;
    }

    /** @param array<string, mixed> $claims */
    public function sign(array $claims): string
    {
        return JWT::encode($claims, $this->key, $this->algorithm, $this->name);
    }

    /** @return array<string, string> without `alg`, that a service can leave out */
    public function published(): array
    {
        $numbers = $this->curve === '' ? ['n', 'e'] : ['x', 'y'];
        $letters = array_map($this->number(...), array_combine($numbers, $numbers));
        $kind = $this->curve === '' ? ['kty' => 'RSA'] : ['kty' => 'EC', 'crv' => $this->curve];

        return ['kid' => $this->name, 'use' => 'sig', ...$kind, ...$letters];
    }

    private function number(string $name): string
    {
        $details = openssl_pkey_get_details($this->key);
        $numbers = is_array($details) ? $details[$this->curve === '' ? 'rsa' : 'ec'] ?? [] : [];
        $number = is_array($numbers) ? $numbers[$name] ?? '' : '';

        $size = self::COORDINATE_BYTES[$this->curve] ?? 0;

        return JWT::urlsafeB64Encode(str_pad(is_string($number) ? $number : '', $size, "\0", STR_PAD_LEFT));
    }

    /** @return string the public part as a file, that a stranger can take for a secret */
    public function publicFile(): string
    {
        $details = openssl_pkey_get_details($this->key);

        return is_array($details) && is_string($details['key'] ?? null) ? $details['key'] : '';
    }
}
