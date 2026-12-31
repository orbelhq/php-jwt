<?php

declare(strict_types=1);

namespace Depot\Parcels\Application;

use Depot\Parcels\Application\Views\SenderView;
use Orbel\Application\Caller;

final readonly class ShowSender
{
    public function run(Caller $caller): SenderView
    {
        return new SenderView($caller->id);
    }
}
