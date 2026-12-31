<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use DateTimeImmutable;
use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use Orbel\Security\TokenVerifier;
use Override;
use SensitiveParameter;
use UnexpectedValueException;

/**
 * Knows who a token of the company names, once everything in it is right (J67).
 *
 * @link https://www.rfc-editor.org/rfc/rfc8725
 * @internal
 */
final readonly class CompanyTokens implements TokenVerifier
{
    /** The clocks of two companies are never exactly the same. */
    private const int SECONDS_BETWEEN_TWO_CLOCKS = 60;

    /** @param string $issuer the address of the service, as each of its tokens writes it */
    public function __construct(private string $issuer, private string $audience, private ServiceKeys $keys) {}

    #[Override]
    public function findUserId(#[SensitiveParameter] string $token, DateTimeImmutable $now): ?string
    {
        try {
            return $this->userIdIn($token, $now);
        } catch (TokenRefused) {
            return null;
        }
    }

    private function userIdIn(#[SensitiveParameter] string $token, DateTimeImmutable $now): string
    {
        $claims = self::decode($token, $this->keyOf($token, $now), $now);

        if (!$claims->isFor($this->audience)) {
            throw new TokenRefused('This token is for another application.');
        }

        if (!$claims->ends()) {
            throw new TokenRefused('This token never ends.');
        }

        return $claims->text('sub');
    }

    /** The token only says which key to try: this key then proves the rest. */
    private function keyOf(#[SensitiveParameter] string $token, DateTimeImmutable $now): Key
    {
        $parts = explode('.', $token);

        // Nobody calls the service for the token of another one.
        if (Claims::unchecked($parts[1] ?? '')->text('iss') !== $this->issuer) {
            throw new TokenRefused('This project knows no such issuer.');
        }

        return $this->keys->find(Claims::unchecked($parts[0])->text('kid'), $now)
            ?? throw new TokenRefused('The service published no such key.');
    }

    private static function decode(#[SensitiveParameter] string $token, Key $key, DateTimeImmutable $now): Claims
    {
        $before = [JWT::$leeway, JWT::$timestamp];
        [JWT::$leeway, JWT::$timestamp] = [self::SECONDS_BETWEEN_TWO_CLOCKS, $now->getTimestamp()];

        try {
            return new Claims(JWT::decode($token, $key));
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException $error) {
            throw new TokenRefused('The library refused this token.', previous: $error);
        } finally {
            [JWT::$leeway, JWT::$timestamp] = $before;
        }
    }
}
