# Royal Roulette

Royal Roulette is an original European single-zero roulette practice module for Laravel. It is a non-cash entertainment game: no deposits, wagers, cash prizes, withdrawals, cash-out, or redeemable balances.

## Package status

This is an initial backend implementation, **not yet a complete playable game or marketplace-ready release**. A custom responsive wheel/table interface, scheduled round orchestration, comprehensive automated tests, clean-host package tests, and full security review remain required.

## Install

Requires PHP 8.3+, Laravel 13.x, Composer 2.x, and a supported relational database.

Add a Composer path repository pointing to packages/gameply/royal-roulette, then run:

    composer require gameply/royal-roulette:@dev
    php artisan vendor:publish --tag=royal-roulette-config
    php artisan migrate

## Authorization

The host application must define the manage-royal-roulette-rounds Laravel Gate ability for creating and resolving rounds. Player endpoints use authenticated middleware. Player identity is taken from the authenticated principal, never from request input.

## Endpoints

- POST /royal-roulette/rounds — manager creates a round.
- GET /royal-roulette/rounds/{round} — view round state; result and seed are withheld until resolved.
- POST /royal-roulette/rounds/{round}/predictions — authenticated player submits predictions.
- POST /royal-roulette/rounds/{round}/resolve — manager resolves an expired round.

## Integrity notes

The result is generated server-side with PHP random_int(0, 36). A SHA-256 commitment binds the round UUID, random seed, and result before the round is exposed. The seed is revealed only after resolution so a client can recompute the commitment. This is an audit aid, not proof that an operator cannot withhold a round; monitoring and independent review remain necessary.

## Remaining release gates

A production release still needs a polished custom UI, automated unit/feature/security tests, scheduled round orchestration, rate limiting, clean-host installation tests, migration/rollback verification, accessibility review, and a full security review. Do not enable this package in production until those gates pass.
