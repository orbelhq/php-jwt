<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use LogicException;
use Orbel\Http\Client\Http;
use Orbel\Http\Client\ServiceFailed;
use Orbel\Http\Client\ServiceUnavailable;

/**
 * Asks the service where it publishes its keys.
 *
 * @link https://openid.net/specs/openid-connect-discovery-1_0.html
 * @internal
 */
final readonly class Discovery
{
    private const string DOCUMENT = '/.well-known/openid-configuration';

    public function __construct(public string $issuer) {}

    public function readKeys(int $minute): PublishedKeys
    {
        try {
            return PublishedKeys::of(Http::get($this->keysAddress())->json(), $minute);
        } catch (ServiceFailed $error) {
            throw new ServiceUnavailable('Nobody can read the keys of the sign in service.', $error->response);
        }
    }

    private function keysAddress(): string
    {
        $document = Http::get(rtrim($this->issuer, '/') . self::DOCUMENT)->json();
        [$issuer, $keys] = [$document['issuer'] ?? null, $document['jwks_uri'] ?? null];

        if (!is_string($issuer) || !is_string($keys)) {
            throw new ServiceFailed('This service does not say where its keys are.');
        }

        // The keys of one service would then prove the tokens of another one.
        return $issuer === $this->issuer ? $keys : throw new LogicException(
            "The sign in service calls itself {$issuer}, and the setting says {$this->issuer}. "
            . 'Write in the setting exactly what the service says (J68).',
        );
    }
}
