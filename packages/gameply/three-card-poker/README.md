# Gameply Three Card Poker

Standalone Laravel package for three-card dealer-comparison decision practice.

## Rules

- Standard 52-card deck; three player cards and three dealer cards.
- Exactly one dealer up-card is visible before the decision; two remain hidden.
- Player chooses Continue or Fold once.
- Dealer qualifies with Queen-high or better, or any pair or stronger.
- Three-card rankings: Straight Flush, Three of a Kind, Straight, Flush, One Pair, High Card.
- Straight outranks Flush. A-2-3 is the lowest straight; Q-K-A is the highest.
- Practice scoring is configurable and has no monetary or redemption value.

## Security

- Server-side Fisher–Yates shuffle using PHP random_int.
- Dealer hand and deck encrypted at rest.
- Player identity derived from authenticated Laravel principal.
- Hidden dealer cards and deck withheld until decision is locked and resolved.
- Ownership, state version, idempotency key, transactions, row locks, and per-player creation locks.
- Hourly round quota and separate per-minute decision limit.
- Safe audit events without hidden cards or deck contents.
- Disabled module removes UI and API routes.

## Routes

- GET /three-card-poker — player interface.
- GET /three-card-poker/rounds/current — current/latest round and recent history.
- POST /three-card-poker/rounds — create a round.
- GET /three-card-poker/rounds/{round} — read owned round.
- POST /three-card-poker/rounds/{round}/decision — Continue or Fold.

## Installation

    composer require gameply/three-card-poker
    php artisan vendor:publish --tag=three-card-poker-config
    php artisan migrate

PHP 8.3+, Laravel 13.x. Free practice only; no wagers, cash prizes, wallets, or redeemable points. Manual browser QA and independent security review remain production release gates.
