<?php

declare(strict_types=1);

use Depot\Notifications\Infrastructure\AlphaPush;
use Orbel\Notifications\Channel;

Channel::push(AlphaPush::class);
