<?php

declare(strict_types=1);

use Depot\Parcels\Application\ShowSender;
use Orbel\Routing\Route;

Route::get('/v1/sender', ShowSender::class);
Route::get('/v1/visitor', ShowSender::class)->public();
