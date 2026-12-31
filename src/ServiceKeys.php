<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use DateTimeImmutable;
use Firebase\JWT\Key;
use Orbel\Http\Client\ServiceUnavailable;

/**
 * The keys of the service, shared by the requests of this server.
 *
 * @internal
 */
final readonly class ServiceKeys
{
    private const int MINUTES_KEPT = 60;

    private const int SECONDS_OF_A_MINUTE = 60;

    private const int MOST_SECONDS_OF_WAITING = 3;

    private const int NANOSECONDS_OF_A_SECOND = 1_000_000_000;

    private const int MICROSECONDS_BETWEEN_TWO_LOOKS = 20_000;

    public function __construct(private Discovery $service) {}

    /** An unknown key is maybe a new one. */
    public function find(string $name, DateTimeImmutable $now): ?Key
    {
        $minute = intdiv($now->getTimestamp(), self::SECONDS_OF_A_MINUTE);

        return $this->known($minute)?->find($name) ?? $this->ofThisMinute($minute)->find($name);
    }

    /** Only one request reads them in a minute, whatever the service answers: a stranger can invent names (J68). */
    private function ofThisMinute(int $minute): PublishedKeys
    {
        if (!apcu_enabled() || apcu_add($this->entry("turn:{$minute}"), true, 2 * self::SECONDS_OF_A_MINUTE)) {
            return $this->read($minute);
        }

        if ($this->known($minute) === null) {
            $this->waitForTheOneThatReads($minute);
        }

        $known = $this->known($minute);

        return $known !== null && $known->minute >= $minute
            ? $known
            : throw new ServiceUnavailable('Nobody could read the keys of the sign in service in this minute.');
    }

    private function read(int $minute): PublishedKeys
    {
        try {
            $keys = $this->service->readKeys($minute);
            $this->keep($keys);

            return $keys;
        } finally {
            apcu_store($this->entry("end:{$minute}"), true, 2 * self::SECONDS_OF_A_MINUTE);
        }
    }

    /** A slow answer never replaces the one of a later minute. */
    private function keep(PublishedKeys $keys): void
    {
        $known = $this->known($keys->minute);

        if ($known === null || $known->minute < $keys->minute) {
            apcu_store($this->entry('keys'), $keys, self::MINUTES_KEPT * self::SECONDS_OF_A_MINUTE);
        }
    }

    /** Those who come after a wait that was too long do not wait: a silent service would keep every thread. */
    private function waitForTheOneThatReads(int $minute): void
    {
        $end = hrtime(true) + self::MOST_SECONDS_OF_WAITING * self::NANOSECONDS_OF_A_SECOND;

        while (!apcu_exists($this->entry("end:{$minute}")) && hrtime(true) < $end) {
            usleep(self::MICROSECONDS_BETWEEN_TWO_LOOKS);
        }

        apcu_store($this->entry("end:{$minute}"), true, 2 * self::SECONDS_OF_A_MINUTE);
    }

    private function known(int $minute): ?PublishedKeys
    {
        $known = apcu_fetch($this->entry('keys'));

        return $known instanceof PublishedKeys && $minute - $known->minute < self::MINUTES_KEPT ? $known : null;
    }

    private function entry(string $name): string
    {
        return "jwt:{$name}:{$this->service->issuer}";
    }
}
