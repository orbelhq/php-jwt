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
    public function testRefusesAWrongToken(array $changes, string $reason): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $refused = $project->get('/v1/sender', $service->token($project, $changes));

        self::assertSame([401, $reason], [$refused->status, $refused->reason]);
        $notSignedIn = $project->get('/v1/sender');
        self::assertSame($notSignedIn->content, $refused->content);
        self::assertSame('Bearer', $refused->headers['WWW-Authenticate'] ?? '');
    }

    /** @return array<string, array{array<string, mixed>, string}> the claims, then the reason that the logs give */
    public static function wrongClaims(): array
    {
        return [
            'for another application' => [['aud' => 'desk'], 'wrong_audience'],
            'for an application whose name starts in the same way' => [['aud' => 'depot-2'], 'wrong_audience'],
            'for a list that has names' => [['aud' => ['api' => 'depot']], 'wrong_audience'],
            'for nobody in particular' => [['aud' => null], 'wrong_audience'],
            'of another service' => [['iss' => 'https://login.example.org'], 'wrong_issuer'],
            'of no service' => [['iss' => null], 'invalid_token'],
            'without an end' => [['exp' => null], 'invalid_token'],
            'without a user' => [['sub' => null], 'invalid_token'],
            'with an empty user' => [['sub' => ''], 'invalid_token'],
            'with a user that is not a text' => [['sub' => 42], 'invalid_token'],
            'with a user of 256 letters' => [['sub' => str_repeat('a', 256)], 'invalid_token'],
            'that names the core' => [['sub' => 'system'], 'invalid_token'],
        ];
    }

    #[TestWith(['1 hour', 200, ''], 'at its end')]
    #[TestWith(['3659 seconds', 200, ''], 'while two clocks can differ')]
    #[TestWith(['3660 seconds', 401, 'token_expired'], 'a minute after its end')]
    public function testRefusesATokenThatIsOver(string $waited, int $status, string $reason): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);
        $token = $service->token($project);

        $project->clock->advance($waited);

        $answer = $project->get('/v1/sender', $token);
        self::assertSame([$status, $reason], [$answer->status, $answer->reason]);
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

        self::assertSame('invalid_token', $project->get('/v1/sender', $stolen)->reason);
    }

    public function testRefusesAKeyThatTheServiceNeverPublished(): void
    {
        $service = new PlayedService();
        $project = new JwtProject($service);

        $unknown = new PlayedKey(name: 'key-of-nobody')->sign($service->claims($project));

        self::assertSame('unknown_signing_key', $project->get('/v1/sender', $unknown)->reason);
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
