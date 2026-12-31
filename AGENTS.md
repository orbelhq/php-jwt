# Write the package `jwt` of Orbel for PHP

This package accepts the accounts that a company already has. The rules are the ones of the core, without exception:
read its [AGENTS.md](https://github.com/orbelhq/php-framework/blob/4.x/AGENTS.md) before you write anything. When you
cannot read it, stop and say so. This file only says what is different here.

## Never invent
- The page `24-paquets` of the rules of Orbel 4.0 decides what this package does, with its rules J65 to J72.
- What the core already does stays in the core: what a route asks, the limits, the refusals. This package only says who
  a token names.

## Where things go
- `OutsideAccounts` is all that a project writes. Everything else is `@internal`.
- `JwtPackage` is what the core reads.

## Security
- Nothing in a token is true before its signature is checked, and the token never chooses the algorithm.
- A refusal never says why, neither to the caller nor in its time.
- A stranger never makes this server call the service at each request.
- No token reaches a log.

## Tests
- `tests/Witness/jwt` is the project that the common tests call. The tests of this folder use it too, with `JwtProject`,
  through its addresses. `PlayedService` answers in the place of the service.
