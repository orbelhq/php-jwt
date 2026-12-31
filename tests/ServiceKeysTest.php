<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class ServiceKeysTest extends TestCase
{
    public function testReadsTheKeysOnceForManyTokens(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $project->sender($service->token($project));
        $project->sender($service->token($project, ['sub' => 'tom']));

        self::assertSame(
            ["{$service->issuer}/.well-known/openid-configuration", "{$service->issuer}/keys"],
            $service->called,
        );
    }

    /** A stranger who invents names never makes this server call the service each time. */
    public function testReadsThemAgainForANewKeyOnceAMinute(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $project->sender($service->token($project));
        $new = new PlayedKey('key-2');
        $service->keys = [$new->published()];
        $token = $new->sign($service->claims($project));

        $project->clock->advance('59 seconds');
        self::assertSame([401, 2], [$project->get('/v1/sender', $token)->status, count($service->called)]);
        $project->clock->advance('1 second');
        self::assertSame([200, 4], [$project->get('/v1/sender', $token)->status, count($service->called)]);
    }

    #[TestWith(['59 minutes', 2])]
    #[TestWith(['60 minutes', 4])]
    public function testKeepsThemAnHour(string $waited, int $calls): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $project->sender($service->token($project));

        $project->clock->advance($waited);
        $project->sender($service->token($project));

        self::assertCount($calls, $service->called);
    }

    /** The first requests of a server come before any key. */
    public function testCallsAnAbsentServiceOnceAMinuteToo(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $service->status = 500;

        $refused = $project->get('/v1/sender', $service->token($project));
        self::assertSame(503, $refused->status);
        self::assertStringContainsString('"service_unavailable"', $refused->content);

        $service->status = 200;
        $start = hrtime(true);
        self::assertSame(503, $project->get('/v1/sender', $service->token($project))->status);
        self::assertLessThan(1_000_000_000, hrtime(true) - $start);
        self::assertCount(1, $service->called);
        $project->clock->advance('1 minute');
        self::assertSame(200, $project->get('/v1/sender', $service->token($project))->status);
    }

    public function testCallsAServiceWithAnotherNameOnceAMinuteToo(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $service->name = 'https://login.example.org';

        self::assertSame([500, 503], [
            $project->get('/v1/sender', $service->token($project))->status,
            $project->get('/v1/sender', $service->token($project))->status,
        ]);
        self::assertCount(1, $service->called);
    }

    public function testKeepsTheKnownKeysWhileTheServiceIsAbsent(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $project->sender($service->token($project));
        $invented = new PlayedKey('invented')->sign($service->claims($project));
        $project->clock->advance('60 seconds');
        $service->status = 500;

        self::assertSame([503, 503], [
            $project->get('/v1/sender', $invented)->status,
            $project->get('/v1/sender', $invented)->status,
        ]);
        self::assertCount(3, $service->called);
        self::assertSame(200, $project->get('/v1/sender', $service->token($project))->status);
    }

    /** A stranger would keep every thread of the server while a silent service answers nothing. */
    public function testWaitsForNobodyWhenItKnowsSomeKeys(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $project->sender($service->token($project));
        $project->clock->advance('60 seconds');
        $invented = new PlayedKey('invented')->sign($service->claims($project));
        $answers = [];
        $service->meanwhile = static function () use ($service, $project, $invented, &$answers): void {
            $service->meanwhile = null;
            $start = hrtime(true);
            $answers = [
                $project->get('/v1/sender', $invented)->status,
                $project->get('/v1/sender', $service->token($project))->status,
                hrtime(true) - $start < 1_000_000_000,
            ];
        };

        $project->get('/v1/sender', $invented);

        self::assertSame([503, 200, true], $answers);
    }

    /** The second one knows that the first one waited for nothing. */
    public function testWaitsAMomentForTheFirstKeys(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $answers = [];
        $service->meanwhile = static function () use ($service, $project, &$answers): void {
            $service->meanwhile = null;
            $answers = [
                $project->get('/v1/sender', $service->token($project))->status,
                $project->get('/v1/sender', $service->token($project))->status,
            ];
        };
        $start = hrtime(true);

        $project->get('/v1/sender', $service->token($project));

        self::assertSame([503, 503], $answers);
        self::assertEqualsWithDelta(3, (hrtime(true) - $start) / 1_000_000_000, 1);
    }

    public function testKeepsTheNewestKeysWhenAnOldAnswerComesLate(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $old = $service->keys;
        $new = new PlayedKey('key-2');
        $token = $new->sign($service->claims($project));
        $service->meanwhile = static function () use ($service, $project, $new, $token, $old): void {
            $service->meanwhile = null;
            $project->clock->advance('1 minute');
            $service->keys = [$new->published()];
            $project->get('/v1/sender', $token);
            $service->keys = $old;
        };

        $project->get('/v1/sender', $service->token($project));

        self::assertSame(200, $project->get('/v1/sender', $token)->status);
    }
}
