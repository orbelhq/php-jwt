<?php

declare(strict_types=1);

namespace Depot\Notifications\Infrastructure;

use Orbel\Notifications\PushAddress;
use Orbel\Notifications\PushAddresses;
use Override;

/** This project has no phone yet. */
final readonly class ProjectPushAddresses implements PushAddresses
{
    #[Override]
    public function listByUser(string $userId): array
    {
        return [];
    }

    #[Override]
    public function forget(PushAddress $address): void {}
}
