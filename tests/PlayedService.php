<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use Closure;
use Orbel\Application\Json;
use Orbel\Http\Client\Client;
use Orbel\Http\Client\HttpRequest;
use Orbel\Http\Client\HttpResponse;
use Override;

/** The sign in service of a company, with an address that no other test has: the server remembers its keys. */
final class PlayedService implements Client
{
    public string $issuer;

    /** What it calls itself. */
    public string $name;

    public int $status = 200;

    /** @var ?Closure(): void what happens while it prepares its answer */
    public ?Closure $meanwhile = null;

    /** @var list<mixed> */
    public array $keys;

    /** @var list<string> the addresses that the project called */
    public array $called = [];

    public function __construct(public PlayedKey $key = new PlayedKey())
    {
        $this->issuer = 'https://login-' . bin2hex(random_bytes(6)) . '.example.com/staff';
        $this->name = $this->issuer;
        $this->keys = [$key->published()];
    }

    #[Override]
    public function send(HttpRequest $request): HttpResponse
    {
        $this->called[] = $request->url;
        $this->meanwhile?->__invoke();
        $isDocument = str_ends_with($request->url, '/.well-known/openid-configuration');
        $body = $isDocument
            ? ['issuer' => $this->name, 'jwks_uri' => "{$this->issuer}/keys"]
            : ['keys' => $this->keys];

        return new HttpResponse($this->status, Json::text($body))->orThrow('The service failed.');
    }

    /**
     * @param array<string, mixed> $changes a null takes the claim away
     * @return array<string, mixed>
     */
    public function claims(JwtProject $project, array $changes = []): array
    {
        $now = $project->clock->now()->getTimestamp();
        $usual = ['iss' => $this->issuer, 'aud' => 'depot', 'sub' => 'ada', 'iat' => $now, 'exp' => $now + 3_600];

        return array_filter([...$usual, ...$changes], static fn(mixed $value): bool => $value !== null);
    }

    /** @param array<string, mixed> $changes a null takes the claim away */
    public function token(JwtProject $project, array $changes = []): string
    {
        return $this->key->sign($this->claims($project, $changes));
    }
}
