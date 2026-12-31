<?php

declare(strict_types=1);

use Orbel\Jwt\OutsideAccounts;

OutsideAccounts::from('COMPANY_LOGIN_URL', audience: 'depot');
OutsideAccounts::from('PARTNER_LOGIN_URL', audience: 'depot');
