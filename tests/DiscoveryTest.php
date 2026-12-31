<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use LogicException;
use Orbel\Http\Client\Http;
use Orbel\Http\Client\ServiceUnavailable;
use Orbel\Jwt\Discovery;
use Override;
use PHPUnit\Framework\TestCase;

final class DiscoveryTest extends TestCase
{
    #[Override]
    protected function tearDown(): void
    {
        Http::stopFaking();
    }

    /** Auth0 ends its name with a slash, and the address of the document has one all the same. */
    public function testReadsTheDocumentOfAnAddressThatEndsWithASlash(): void
    {
        Http::fake(body: [
            'issuer' => 'https://login.example.com/',
            'jwks_uri' => 'https://keys.example.com/all',
            'keys' => [new PlayedKey()->published()],
        ]);

        new Discovery('https://login.example.com/')->readKeys(0);

        self::assertSame(
            ['https://login.example.com/.well-known/openid-configuration', 'https://keys.example.com/all'],
            array_column(Http::sent(), 'url'),
        );
    }

    public function testSaysWhatToWriteWhenTheServiceHasAnotherName(): void
    {
        Http::fake(body: ['issuer' => 'https://login.example.com/', 'jwks_uri' => 'https://keys.example.com/all']);

        $this->expectExceptionObject(new LogicException(
            'The sign in service calls itself https://login.example.com/, and the setting says '
            . 'https://login.example.com. Write in the setting exactly what the service says (J68).',
        ));

        new Discovery('https://login.example.com')->readKeys(0);
    }

    public function testRefusesAnAnswerThatIsNotTheDocument(): void
    {
        Http::fake(body: ['maintenance' => true]);

        $this->expectException(ServiceUnavailable::class);

        new Discovery('https://login.example.com')->readKeys(0);
    }
}
