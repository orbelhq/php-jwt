<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use RuntimeException;

/**
 * Its message is for a developer: the caller only reads that nobody is signed in (J67).
 *
 * @internal
 */
final class TokenRefused extends RuntimeException {}
