<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use InvalidArgumentException;
use LogicException;
use Orbel\Composition\Package\DeclaredFile;
use Orbel\Config\Settings;
use Uri\WhatWg\Url;

/**
 * The line that a project writes in its file `OutsideAccounts.php`.
 *
 * @internal
 */
final readonly class DeclaredService
{
    private function __construct(private string $setting, public string $audience) {}

    public static function declare(string $setting, string $audience): void
    {
        if (trim($setting) === '' || trim($audience) === '') {
            throw new LogicException(
                'OutsideAccounts.php names the setting that holds the address of the service, then this API in that '
                . "service. Write OutsideAccounts::from('COMPANY_LOGIN_URL', audience: 'shop') (J65).",
            );
        }

        OpenFile::add(new self($setting, $audience));
    }

    public static function in(DeclaredFile $file): self
    {
        $services = OpenFile::read($file);

        return count($services) === 1 ? $services[0] : throw new LogicException(
            "{$file->name} names " . count($services) . ' services. Write OutsideAccounts::from() once (J72).',
        );
    }

    /** @return string as the project wrote it, because the tokens hold exactly the same text */
    public function issuer(Settings $settings): string
    {
        $issuer = $settings->text($this->setting);
        $address = Url::parse($issuer);
        $isLocal = $settings->withUsual(['ENVIRONMENT' => 'production'])->text('ENVIRONMENT') === 'local';
        $isRight = $address !== null
            && [$address->getUsername(), $address->getQuery(), $address->getFragment()] === [null, null, null]
            && in_array($address->getScheme(), $isLocal ? ['https', 'http'] : ['https'], true);

        return $isRight ? $issuer : throw new InvalidArgumentException(
            "{$this->setting} is wrong. Write the address that the service gives as its issuer, "
            . 'such as https://login.example.com/staff (J69).',
        );
    }
}
