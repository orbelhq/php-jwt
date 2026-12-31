<?php

declare(strict_types=1);

namespace Orbel\Jwt;

/** The users of the project have their account in the sign in service of a company. */
final class OutsideAccounts
{
    /**
     * @param string $setting its name, such as `COMPANY_LOGIN_URL`
     * @param string $audience the name of this API in that service: a token for another application is refused
     */
    public static function from(string $setting, string $audience): void
    {
        DeclaredService::declare($setting, $audience);
    }
}
