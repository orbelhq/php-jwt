<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use DateTimeImmutable;
use DomainException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use Orbel\Security\IssuedTokens;
use Override;
use SensitiveParameter;
use UnexpectedValueException;

/**
 * Knows who a token of the company names, once everything in it is right (J67).
 *
 * @link https://www.rfc-editor.org/rfc/rfc8725
 * @internal
 */
final readonly class CompanyTokens implements IssuedTokens
{
    /** The clocks of two companies are never exactly the same. */
    private const int SECONDS_BETWEEN_TWO_CLOCKS = 60;

    /** @param string $issuer the address of the service, as each of its tokens writes it */
    public function __construct(private string $issuer, private string $audience, private ServiceKeys $keys) {}

    #[Override]
    public function issuer(): string
    {
        return $this->issuer;
    }

    #[Override]
    public function userIdIn(#[SensitiveParameter] string $token, DateTimeImmutable $now): string
    {
        $claims = self::decode($token, $this->keyOf($token, $now), $now);

        if (!$claims->isFor($this->audience)) {
            throw Refusal::WrongAudience->error();
        }

        if (!$claims->ends()) {
            throw Refusal::Invalid->error();
        }

        return $claims->text('sub');
    }

    /** The token only says which key to try: this key then proves the rest. */
    private function keyOf(#[SensitiveParameter] string $token, DateTimeImmutable $now): Key
    {
        $parts = explode('.', $token);

        // Nobody calls the service for the token of another one.
        if (Claims::unchecked($parts[1] ?? '')->text('iss') !== $this->issuer) {
            throw Refusal::WrongIssuer->error();
        }

        return $this->keys->find(Claims::unchecked($parts[0])->text('kid'), $now)
            ?? throw Refusal::UnknownSigningKey->error();
    }

    private static function decode(#[SensitiveParameter] string $token, Key $key, DateTimeImmutable $now): Claims
    {
        $before = [JWT::$leeway, JWT::$timestamp];
        [JWT::$leeway, JWT::$timestamp] = [self::SECONDS_BETWEEN_TWO_CLOCKS, $now->getTimestamp()];

        try {
            return new Claims(JWT::decode($token, $key));
        } catch (ExpiredException $error) {
            throw Refusal::Expired->error($error);
        } catch (DomainException|InvalidArgumentException|UnexpectedValueException $error) {
            throw Refusal::Invalid->error($error);
        } finally {
            [JWT::$leeway, JWT::$timestamp] = $before;
        }
    }
}
