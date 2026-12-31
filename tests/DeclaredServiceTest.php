<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use InvalidArgumentException;
use LogicException;
use Orbel\Composition\Package\DeclaredFile;
use Orbel\Config\Settings;
use Orbel\Jwt\DeclaredService;
use Orbel\Jwt\OutsideAccounts;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class DeclaredServiceTest extends TestCase
{
    private const string LINE = "Orbel\Jwt\OutsideAccounts::from('COMPANY_LOGIN_URL', audience: 'depot');";

    #[TestWith(['https://login.example.com/staff', 'production'])]
    #[TestWith(['https://login.example.com/', 'local'])]
    #[TestWith(['http://localhost:8080/realms/staff', 'local'])]
    public function testKeepsTheAddressAsTheProjectWroteIt(string $address, string $environment): void
    {
        self::assertSame($address, self::issuer($address, $environment));
    }

    #[TestWith(['http://login.example.com', 'production'], 'an address that anybody can change on the way')]
    #[TestWith(['http://login.example.com', ''], 'the same one without any environment')]
    #[TestWith(['ftp://login.example.com', 'local'])]
    #[TestWith(['login.example.com', 'local'])]
    #[TestWith(['https://ada:secret@login.example.com', 'local'])]
    #[TestWith(['https://login.example.com?realm=staff', 'local'])]
    #[TestWith(['https://login.example.com#staff', 'local'])]
    public function testRefusesAnAddressThatIsNotTheOneOfAService(string $address, string $environment): void
    {
        $this->expectExceptionObject(new InvalidArgumentException(
            'COMPANY_LOGIN_URL is wrong. Write the address that the service gives as its issuer, '
            . 'such as https://login.example.com/staff (J69).',
        ));

        self::issuer($address, $environment);
    }

    #[TestWith(["Orbel\Jwt\OutsideAccounts::from('COMPANY_LOGIN_URL', audience: ' ');", '(J65)'], 'an empty audience')]
    #[TestWith(["Orbel\Jwt\OutsideAccounts::from('', audience: 'depot');", '(J65)'], 'an empty setting')]
    #[TestWith([self::LINE . self::LINE, 'names 2 services. Write OutsideAccounts::from() once (J72)'], 'two lines')]
    #[TestWith(['', 'names 0 services. Write OutsideAccounts::from() once (J72)'], 'no line')]
    public function testRefusesAFileThatDoesNotNameOneService(string $lines, string $reason): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($reason);

        self::service($lines);
    }

    public function testRefusesTheLineInAnotherFile(): void
    {
        $this->expectExceptionObject(new LogicException(
            'OutsideAccounts::from() is written in src/<Domain>/EntryPoints/OutsideAccounts.php (J65).',
        ));

        OutsideAccounts::from('COMPANY_LOGIN_URL', audience: 'depot');
    }

    private static function issuer(string $address, string $environment): string
    {
        $settings = new Settings(['COMPANY_LOGIN_URL' => $address, 'ENVIRONMENT' => $environment]);

        return self::service(self::LINE)->issuer($settings);
    }

    private static function service(string $lines): DeclaredService
    {
        $file = sys_get_temp_dir() . '/OutsideAccounts-' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($file, "<?php {$lines}");

        return DeclaredService::in(new DeclaredFile($file));
    }
}
