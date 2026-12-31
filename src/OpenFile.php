<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use LogicException;
use Orbel\Composition\Package\DeclaredFile;

/**
 * `OutsideAccounts::from()` is a whole instruction, so it finds here the file that is open.
 *
 * @internal
 */
final class OpenFile
{
    private static ?self $open = null;

    /** @var list<DeclaredService> */
    private array $services = [];

    /** @return list<DeclaredService> */
    public static function read(DeclaredFile $file): array
    {
        $reading = new self();
        self::$open = $reading;

        try {
            $file->run();
        } finally {
            self::$open = null;
        }

        return $reading->services;
    }

    public static function add(DeclaredService $service): void
    {
        $file = self::$open ?? throw new LogicException(
            'OutsideAccounts::from() is written in src/<Domain>/EntryPoints/OutsideAccounts.php (J65).',
        );

        $file->services[] = $service;
    }
}
