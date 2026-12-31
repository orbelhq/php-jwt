<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PublishedKeysTest extends TestCase
{
    /** @param array<string, string> $written what the service adds to its key */
    #[TestWith(['RS256', '', []], 'a key that names no algorithm')]
    #[TestWith(['RS256', '', ['alg' => 'RS256']])]
    #[TestWith(['RS512', '', ['alg' => 'RS512']])]
    #[TestWith(['ES256', 'P-256', []])]
    #[TestWith(['ES384', 'P-384', []])]
    public function testAcceptsTheAlgorithmOfTheKey(string $algorithm, string $curve, array $written): void
    {
        $service = new PlayedService(new PlayedKey(algorithm: $algorithm, curve: $curve));
        $service->keys = [$written + $service->key->published()];
        $project = new JwtProject($service);

        self::assertSame('200 {"id":"ada"}', $project->sender($service->token($project)));
    }

    public function testRefusesAnotherAlgorithmThanTheOneOfTheKey(): void
    {
        $service = new PlayedService(new PlayedKey(algorithm: 'RS512'));
        $project = new JwtProject($service);

        self::assertSame(401, $project->get('/v1/sender', $service->token($project))->status);
    }

    public function testAcceptsAKeyOfEdwards(): void
    {
        $pair = sodium_crypto_sign_keypair();
        $service = new PlayedService();
        $letters = rtrim(strtr(base64_encode(sodium_crypto_sign_publickey($pair)), '+/', '-_'), '=');
        $service->keys = [['kid' => 'ed', 'kty' => 'OKP', 'crv' => 'Ed25519', 'x' => $letters]];
        $project = new JwtProject($service);

        $secret = base64_encode(sodium_crypto_sign_secretkey($pair));
        $token = JWT::encode($service->claims($project), $secret, 'EdDSA', 'ed');

        self::assertSame('200 {"id":"ada"}', $project->sender($token));
    }

    /** @param array<string, string> $changes */
    #[TestWith([['use' => 'enc']], 'a key that hides')]
    #[TestWith([['alg' => 'HS256']], 'an algorithm that is not for this key')]
    #[TestWith([['kty' => 'oct', 'k' => 'c2VjcmV0']], 'a secret')]
    public function testIgnoresAKeyThatDoesNotSign(array $changes): void
    {
        $service = new PlayedService();
        $service->keys = [[...$service->key->published(), ...$changes]];
        $project = new JwtProject($service);

        self::assertSame(503, $project->get('/v1/sender', $service->token($project))->status);
    }

    public function testRefusesAKeyOutsideOfItsCurve(): void
    {
        $service = new PlayedService();
        $key = new PlayedKey('key-1', 'ES256', 'P-256');
        $service->keys = [[...$key->published(), 'x' => 'AQAB', 'y' => 'AQAB']];
        $project = new JwtProject($service);

        self::assertSame(401, $project->get('/v1/sender', $key->sign($service->claims($project)))->status);
    }

    /** @param array<string, mixed> $key */
    #[TestWith([['kty' => 'RSA', 'e' => 'AQAB']], 'without its number')]
    #[TestWith([['kty' => 'RSA', 'e' => 'AQAB', 'n' => ['AQAB']]], 'with a list in the place of a text')]
    public function testRefusesAKeyThatNobodyCanRead(array $key): void
    {
        $service = new PlayedService();
        $service->keys = ['not a key', ['kid' => 'key-1', ...$key]];
        $project = new JwtProject($service);

        self::assertSame(401, $project->get('/v1/sender', $service->token($project))->status);
    }
}
