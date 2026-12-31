<?php

declare(strict_types=1);

use Depot\Parcels\Application\ShowSender;
use Depot\Parcels\Application\TeamOnly;
use Orbel\Routing\Route;

Route::get('/v1/sender', ShowSender::class)->recentLogin();
Route::get('/v1/team-sender', ShowSender::class)->guard(TeamOnly::class);
Route::get('/v1/visitor', ShowSender::class)->public();
