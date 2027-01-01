<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use Orbel\Security\TokenRefused;
use Throwable;

/**
 * Why a token proves nobody, as the logs of the project say it (J67).
 *
 * @internal
 */
enum Refusal: string
{
    case Expired = 'token_expired';
    case WrongIssuer = 'wrong_issuer';
    case WrongAudience = 'wrong_audience';
    case UnknownSigningKey = 'unknown_signing_key';

    /** All the rest, such as a false signature, or a claim that is missing. */
    case Invalid = TokenRefused::INVALID;

    public function error(?Throwable $previous = null): TokenRefused
    {
        return new TokenRefused($this->value, $previous);
    }
}
