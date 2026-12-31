<?php

declare(strict_types=1);

namespace Orbel\Jwt;

use LogicException;
use Orbel\Composition\Package\DeclaredFile;
use Orbel\Composition\Package\Package;
use Orbel\Composition\Package\Services;
use Orbel\Config\Settings;
use Orbel\Persistence\Aggregate\Outbox;
use Orbel\Persistence\Transaction\Transaction;
use Orbel\Security\SignIn\Mfa;
use Orbel\Security\TokenVerifier;
use Override;

/** @internal */
final readonly class JwtPackage implements Package
{
    private function __construct(private DeclaredService $service, private Settings $settings) {}

    #[Override]
    public static function file(): string
    {
        return 'OutsideAccounts.php';
    }

    #[Override]
    public static function settingNames(): array
    {
        return [];
    }

    #[Override]
    public static function testSettings(): array
    {
        return ['COMPANY_LOGIN_URL' => 'https://login.example.com'];
    }

    #[Override]
    public static function routeActions(): array
    {
        return [];
    }

    #[Override]
    public static function declaredIn(?DeclaredFile $file, Settings $settings): self
    {
        return $file === null
            ? throw new LogicException('Write OutsideAccounts::from() in OutsideAccounts.php (J65).')
            : new self(DeclaredService::in($file), $settings);
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function completeRoutes(array $routes): void {}

    #[Override]
    public function usesSessions(): bool
    {
        return false;
    }

    #[Override]
    public function usesOutsideAccounts(): bool
    {
        return true;
    }

    #[Override]
    public function tokenVerifier(): TokenVerifier
    {
        $issuer = $this->service->issuer($this->settings);

        return new CompanyTokens($issuer, $this->service->audience, new ServiceKeys(new Discovery($issuer)));
    }

    #[Override]
    public function tables(): array
    {
        return [];
    }

    #[Override]
    public function events(): array
    {
        return [];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function teamActions(): array
    {
        return [];
    }

    #[Override]
    public function mfa(Transaction $transaction): ?Mfa
    {
        return null;
    }

    #[Override]
    public function accountParts(Transaction $transaction): array
    {
        return [];
    }

    #[Override]
    public function partsEndedByNewPassword(Transaction $transaction, Outbox $outbox): array
    {
        return [];
    }

    #[Override]
    public function renewals(Transaction $transaction): array
    {
        return [];
    }

    #[Override]
    public function received(): array
    {
        return [];
    }

    #[Override]
    public function objects(Services $core): array
    {
        return [];
    }
}
