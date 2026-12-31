<?php

declare(strict_types=1);

namespace Depot\Parcels\Application\Views;

use Orbel\Application\View;

final readonly class SenderView extends View
{
    public function __construct(public string $id) {}
}
