<?php

declare(strict_types=1);

namespace Orbel\Jwt\Tests;

use Orbel\Composition\Discovery\ProjectFolder;
use Orbel\Composition\Substitutes;
use Orbel\CompositionRoot;
use Orbel\Config\CoreSettings;
use Orbel\Http\Client\Client;
use Orbel\Http\Client\HttpClient;
use Orbel\Http\Message\IncomingBody;
use Orbel\Http\Message\OutgoingResponse;
use Orbel\Http\Message\Request;
use Orbel\Observability\Metrics\Steps;
use Orbel\Persistence\Engine\Engine;
use Orbel\Testing\TestClock;

/** The project of `Witness/jwt`, where the company of `PlayedService` knows the users. */
final readonly class JwtProject
{
    public const string FOLDER = __DIR__ . '/Witness/jwt';

    public TestClock $clock;

    private CompositionRoot $root;

    /** @param array<string, string> $settings */
    public function __construct(PlayedService $service, array $settings = [])
    {
        $this->clock = new TestClock();
        $file = sys_get_temp_dir() . '/jwt_' . bin2hex(random_bytes(6)) . '.db';
        touch($file);
        $core = new CoreSettings($settings + [
            'COMPANY_LOGIN_URL' => $service->issuer,
            'DATABASE_URL' => "sqlite:{$file}",
            'ENVIRONMENT' => 'local',
            'LOG_LEVEL' => 'error',
            'TRUSTED_PROXIES' => 'none',
        ]);
        $this->root = new CompositionRoot($core, new ProjectFolder(self::FOLDER), new Substitutes(
            $this->clock,
            static fn(Engine $engine): Engine => $engine,
            static fn(HttpClient $client): Client => $service,
            null,
            [],
            [],
        ));
        $this->root->commands->migrate($core)->run([], static function (): void {});
    }

    public function get(string $address, string $token = ''): OutgoingResponse
    {
        $headers = ['authorization' => $token === '' ? '' : "Bearer {$token}"];
        $request = new Request('GET', $address, $headers, IncomingBody::of(''));

        return $this->root->app(Steps::ofAStart())->handle($request, Steps::ofARequest());
    }

    /** @return string the status, then who the action knows */
    public function sender(string $token): string
    {
        $answer = $this->get('/v1/sender', $token);

        return "{$answer->status} {$answer->content}";
    }
}
