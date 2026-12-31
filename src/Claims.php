<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use stdClass;

/**
 * What a token says. Nothing in it is true before its signature is checked.
 *
 * @internal
 */
final readonly class Claims
{
    /** The longest text that a column keeps. */
    private const int LONGEST = 255;

    public function __construct(private stdClass $given) {}

    /** @param string $part of a token, that nobody checked yet */
    public static function unchecked(string $part): self
    {
        $given = json_decode((string) base64_decode(strtr($part, '-_', '+/'), true));

        return new self($given instanceof stdClass ? $given : new stdClass());
    }

    public function text(string $name): string
    {
        $value = $this->given->{$name} ?? null;

        return is_string($value) && $value !== '' && strlen($value) <= self::LONGEST
            ? $value
            : throw new TokenRefused("The token has no right {$name}.");
    }

    /** One text, or a list of them (RFC 7519, section 4.1.3). */
    public function isFor(string $audience): bool
    {
        $named = $this->given->aud ?? null;

        return in_array($audience, is_array($named) ? $named : [$named], true);
    }

    public function ends(): bool
    {
        return isset($this->given->exp);
    }
}
