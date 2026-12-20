# Gameply Teen Patti

Standalone Laravel package for three-card Teen Patti-inspired Showdown/Fold practice.

## Hand rankings

1. Trail / Three of a Kind
2. Pure Sequence
3. Sequence
4. Color
5. Pair
6. High Card

Aces are high for high-card and pair comparison. Sequence order is explicit: A-K-Q, A-2-3, K-Q-J, Q-J-10, and descending runs through 4-3-2. Suits never break ties.

## Decision and practice score

- Showdown: player win 40 points, tie 10, loss 0.
- Fold: 15 points if dealer would win; otherwise 0.
- Practice points have no monetary or redemption value.

## Integrity and security

- Secure 52-card Fisher–Yates shuffle and six-card deal without replacement.
- Player hand is visible; dealer hand, full deck, and nonce remain hidden until decision.
- SHA-256 commitment covers both hands, round UUID, and secret nonce.
- Cards/deck/nonce encrypted at rest.
- Player identity from authenticated Laravel principal.
- Ownership, state version, idempotency, transactions, row locks, and per-player creation locks.
- Hourly round quota and separate decision rate limit.
- Safe audit events do not include hidden dealer cards or nonce.
- Disabled module removes UI and API routes.

## Routes

- GET /teen-patti — player table.
- GET /teen-patti/rounds/current — current/latest round and recent history.
- POST /teen-patti/rounds — create and commit a round.
- GET /teen-patti/rounds/{round} — read owned round.
- POST /teen-patti/rounds/{round}/decision — Showdown or Fold.

## Installation

    composer require gameply/teen-patti
    php artisan vendor:publish --tag=teen-patti-config
    php artisan migrate

PHP 8.3+, Laravel 13.x. Free practice only; no wagers, cash prizes, wallets, or redeemable points. Manual browser QA and independent security review remain production release gates.
