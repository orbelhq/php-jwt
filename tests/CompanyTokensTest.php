<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class CompanyTokensTest extends TestCase
{
    /** @param array<string, mixed> $changes */
    #[TestWith([[]], 'a token for this API')]
    #[TestWith([['aud' => ['desk', 'depot']]], 'a token for several applications')]
    #[TestWith([['email' => 'ada@example.com', 'groups' => ['staff']]], 'a token that says more')]
    public function testKnowsTheUserThatATokenNames(array $changes): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        self::assertSame('200 {"id":"ada"}', $project->sender($service->token($project, $changes)));
    }

    /** @param array<string, mixed> $changes a null takes the claim away */
    #[DataProvider('wrongClaims')]
    public function testRefusesAWrongToken(array $changes): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $refused = $project->get('/v1/sender', $service->token($project, $changes));

        self::assertSame(401, $refused->status);
        self::assertSame($project->get('/v1/sender')->content, $refused->content);
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function wrongClaims(): array
    {
        return [
            'for another application' => [['aud' => 'desk']],
            'for an application whose name starts in the same way' => [['aud' => 'depot-2']],
            'for a list that has names' => [['aud' => ['api' => 'depot']]],
            'for nobody in particular' => [['aud' => null]],
            'of another service' => [['iss' => 'https://login.example.org']],
            'of no service' => [['iss' => null]],
            'without an end' => [['exp' => null]],
            'without a user' => [['sub' => null]],
            'with an empty user' => [['sub' => '']],
            'with a user that is not a text' => [['sub' => 42]],
            'with a user of 256 letters' => [['sub' => str_repeat('a', 256)]],
            'that names the core' => [['sub' => 'system']],
        ];
    }

    #[TestWith(['1 hour', 200], 'at its end')]
    #[TestWith(['3659 seconds', 200], 'while two clocks can differ')]
    #[TestWith(['3660 seconds', 401], 'a minute after its end')]
    public function testRefusesATokenThatIsOver(string $waited, int $status): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $token = $service->token($project);

        $project->clock->advance($waited);

        self::assertSame($status, $project->get('/v1/sender', $token)->status);
    }

    public function testRefusesATokenOfLater(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $later = $project->clock->now()->getTimestamp() + 61;

        self::assertSame(401, $project->get('/v1/sender', $service->token($project, ['nbf' => $later]))->status);
    }

    public function testRefusesATokenThatSomebodyChanged(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $claims = json_encode($service->claims($project, ['sub' => 'tom']));

        $changed = preg_replace(
            '/\..+\./',
            '.' . JWT::urlsafeB64Encode((string) $claims) . '.',
            $service->token($project),
        );

        self::assertSame(401, $project->get('/v1/sender', (string) $changed)->status);
    }

    public function testRefusesTheKeyOfAStrangerWhoTakesTheNameOfAKnownOne(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $stolen = new PlayedKey()->sign($service->claims($project));

        self::assertSame(401, $project->get('/v1/sender', $stolen)->status);
    }

    /** Everybody knows the public key: a server that believes the token takes it for a shared secret (RFC 8725). */
    public function testDoesNotBelieveTheAlgorithmOfTheToken(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $forged = JWT::encode($service->claims($project), $service->key->publicFile(), 'HS256', 'key-1');

        self::assertSame(401, $project->get('/v1/sender', $forged)->status);
    }

    public function testRefusesATokenWithoutSignature(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $parts = [['alg' => 'none', 'kid' => 'key-1'], $service->claims($project)];

        [$header, $claims] = array_map(
            static fn(array $part): string => JWT::urlsafeB64Encode((string) json_encode($part)),
            $parts,
        );

        self::assertSame(401, $project->get('/v1/sender', "{$header}.{$claims}.")->status);
    }

    #[TestWith(['tom'])]
    #[TestWith(['a.b'])]
    #[TestWith(['e30.e30.e30'])]
    #[TestWith(['e30.e30.e30.e30'])]
    public function testRefusesWhatIsNotAToken(string $text): void
    {
        $service = new PlayedService();

        self::assertSame(401, new JwtProject($service)->get('/v1/sender', $text)->status);
        self::assertSame([], $service->called);
    }

    public function testKnowsTheUserOnAPublicAddressToo(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        self::assertSame(['{"id":"ada"}', '{"id":""}'], [
            $project->get('/v1/visitor', $service->token($project))->content,
            $project->get('/v1/visitor')->content,
        ]);
    }

    public function testGivesTheLibraryBackAsItWas(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $project->sender($service->token($project));

        self::assertSame([0, null], [JWT::$leeway, JWT::$timestamp]);
    }
}
