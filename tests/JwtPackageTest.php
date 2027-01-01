<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use InvalidArgumentException;
use LogicException;
use Orbel\Composition\Discovery\ProjectFolder;
use Orbel\Composition\Package\DeclaredFile;
use Orbel\Composition\ProjectSummary;
use Orbel\Config\Settings;
use Orbel\Jwt\JwtPackage;
use Orbel\Security\IssuedTokens;
use Orbel\Testing\TestProject;
use PHPUnit\Framework\TestCase;

final class JwtPackageTest extends TestCase
{
    /** A command shows them before anybody writes the settings (A2). */
    public function testShowsTheRoutesWithoutAnySetting(): void
    {
        $summary = ProjectSummary::written(new ProjectFolder(JwtProject::FOLDER));

        self::assertStringContainsString('"path":"/v1/sender"', $summary);
    }

    public function testStopsTheStartWithoutTheAddressOfTheService(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('COMPANY_LOGIN_URL is missing.');

        new JwtProject(new PlayedService(), ['COMPANY_LOGIN_URL' => '']);
    }

    public function testStartsWithoutAskingTheService(): void
    {
        $service = new PlayedService();

        self::assertSame(200, new JwtProject($service)->get('/v1/visitor')->status);
        self::assertSame([], $service->called);
    }

    public function testAddsNothingElseToTheProject(): void
    {
        self::assertSame([[], []], [JwtPackage::settingNames(), JwtPackage::routeActions()]);
        self::assertSame([], self::package()->teamActions());
    }

    public function testNeedsTheFileOfItsLine(): void
    {
        $this->expectExceptionObject(new LogicException(
            'Write OutsideAccounts::from() in OutsideAccounts.php (J65).',
        ));

        JwtPackage::declaredIn(null, new Settings([]));
    }

    public function testLetsATestSignInWithoutTheService(): void
    {
        $folder = (string) getcwd();
        chdir(JwtProject::FOLDER);

        try {
            $answer = new TestProject()->as('ada')->get('/v1/sender');
        } finally {
            chdir($folder);
        }

        self::assertSame(['id' => 'ada'], $answer->body);
    }

    /** The package `mcp` tells it to the application of an AI, which sends its user there. */
    public function testSaysWhichServiceGivesTheTokens(): void
    {
        $tokens = self::package(['COMPANY_LOGIN_URL' => 'https://login.example.com/staff'])->tokenVerifier();

        self::assertInstanceOf(IssuedTokens::class, $tokens);
        self::assertSame('https://login.example.com/staff', $tokens->issuer());
    }

    /** @param array<string, string> $settings */
    private static function package(array $settings = []): JwtPackage
    {
        $file = new DeclaredFile(JwtProject::FOLDER . '/src/Parcels/EntryPoints/OutsideAccounts.php');

        return JwtPackage::declaredIn($file, new Settings($settings));
    }
}
