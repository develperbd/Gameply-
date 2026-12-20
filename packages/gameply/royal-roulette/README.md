# Royal Roulette

Royal Roulette is an original European single-zero roulette practice module for Laravel. It is a non-cash entertainment game: no deposits, wagers, cash prizes, withdrawals, cash-out, or redeemable balances.

## Package status

Implemented and merged into Gameply Core. CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 63 tests / 228 assertions. A clean Laravel 13 host install without Gameply Core, package migration rollback/reapply, scheduler registration, and resolver command all passed. Manual browser QA and independent security review remain before production or marketplace release.

## Install

Requires PHP 8.3+, Laravel 13.x, Composer 2.x, and a supported relational database.

Add a Composer path repository pointing to packages/gameply/royal-roulette, then run:

    composer require gameply/royal-roulette:@dev
    php artisan vendor:publish --tag=royal-roulette-config
    php artisan migrate

## Authorization

The Gameply host permission seeder creates royal-roulette.manage for the Super Administrator. Other Laravel hosts must define the royal-roulette.manage Gate ability. Player endpoints use authenticated middleware. Player identity is taken from the authenticated principal, never from request input. Player endpoints use authenticated middleware. Player identity is taken from the authenticated principal, never from request input.

## Automatic round resolution

The package records module-owned `round.created`, `prediction.submitted`, and `round.resolved` audit events, including the manager/player actor where available and safe metadata (never the secret seed). It also registers the `royal-roulette:resolve-expired` command and schedules it every minute through Laravel's scheduler. Configure the host scheduler (on cPanel, add a cron entry that runs `php /path/to/artisan schedule:run` every minute). The command resolves expired open rounds transactionally and is safe to run repeatedly. A manager still creates each new round; automatic round creation is not enabled.

## Player workflow

1. A user with the royal-roulette.manage permission creates a practice round.
2. Players open /royal-roulette while authenticated.
3. The page polls the current round, lets each player submit one prediction, and retains submission state after refresh.
4. A manager resolves the round after its close time.
5. The interface animates to the server result, verifies the SHA-256 commitment in the browser, restores player outcomes, displays the last ten results, and shows per-selection probabilities.

## Endpoints

- GET /royal-roulette — responsive player interface.
- GET /royal-roulette/rounds/current — current/latest round state.
- POST /royal-roulette/rounds — manager creates a round.
- GET /royal-roulette/rounds/{round} — view round state; result and seed are withheld until resolved.
- POST /royal-roulette/rounds/{round}/predictions — authenticated player submits predictions.
- POST /royal-roulette/rounds/{round}/resolve — manager resolves an expired round.

## Integrity notes

The result is generated server-side with PHP random_int(0, 36). A SHA-256 commitment binds the round UUID, random seed, and result before the round is exposed. The seed is revealed only after resolution so a client can recompute the commitment. This is an audit aid, not proof that an operator cannot withhold a round; monitoring and independent review remain necessary.

## Automated tests

Run the platform feature and unit suites with:

    php artisan test

The CI suite covers wheel ordering/classification, zero behavior, result commitments, encrypted seed visibility, prediction validation, one-per-round idempotency, overlapping-round prevention, expiry, outcome calculation, audit attribution, player/manager authorization, ownership isolation, recent-result history, and the expired-round command.

## Remaining release gates

A production release still needs manual browser accessibility review on real devices, an independent security review, and staging verification of the host SMTP/authentication setup. Do not enable this package in production until those gates pass.
