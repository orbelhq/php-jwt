<?php

declare(strict_types=1);

namespace Depot\Parcels\Application;

use Orbel\Application\Caller;
use Orbel\Security\Guard;
use Override;

/** The company says who somebody is, and this project what they may do. */
final readonly class TeamOnly implements Guard
{
    private const string MEMBER = 'grace';

    #[Override]
    public function allows(Caller $caller): bool
    {
        return $caller->id === self::MEMBER;
    }
}
