<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use DomainException;
use Firebase\JWT\JWK;
use Firebase\JWT\Key;
use InvalidArgumentException;
use Orbel\Http\Client\ServiceFailed;
use UnexpectedValueException;

/**
 * The keys of a service, as it published them at a moment.
 *
 * @link https://www.rfc-editor.org/rfc/rfc7517
 * @internal
 */
final readonly class PublishedKeys
{
    /** By kind of key. The first one is for a key that names none. A secret that two machines share is not here. */
    private const array ALGORITHMS = [
        'RSA' => ['RS256', 'RS384', 'RS512'],
        'P-256' => ['ES256'],
        'P-384' => ['ES384'],
        'Ed25519' => ['EdDSA'],
    ];

    /**
     * @param array<array<string>> $keys
     * @param int $minute when they were read, since 1970
     */
    private function __construct(private array $keys, public int $minute) {}

    /** @param array<mixed> $answer */
    public static function of(array $answer, int $minute): self
    {
        $given = is_array($answer['keys'] ?? null) ? $answer['keys'] : [];
        $texts = array_map(
            static fn(mixed $key): array => is_array($key) ? array_filter($key, is_string(...)) : [],
            $given,
        );
        $keys = array_filter($texts, self::canSign(...));

        return $keys === []
            ? throw new ServiceFailed('This service published no key that signs.')
            : new self($keys, $minute);
    }

    /** @param array<string> $key */
    private static function canSign(array $key): bool
    {
        return ($key['use'] ?? 'sig') === 'sig' && self::algorithmOf($key) !== null;
    }

    /**
     * A token never chooses it (J67).
     *
     * @param array<string> $key
     */
    private static function algorithmOf(array $key): ?string
    {
        $kind = ($key['kty'] ?? null) === 'RSA' ? 'RSA' : $key['crv'] ?? null;
        $possible = self::ALGORITHMS[$kind ?? ''] ?? [];
        $named = $key['alg'] ?? array_first($possible);

        return array_find($possible, static fn(string $one): bool => $one === $named);
    }

    public function find(string $name): ?Key
    {
        $key = array_find($this->keys, static fn(array $key): bool => ($key['kid'] ?? null) === $name);

        try {
            return $key === null ? null : JWK::parseKey($key, self::algorithmOf($key));
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException) {
            return null;
        }
    }
}
