# Gameply Keno Stars

Standalone Laravel package for five-number selection and probability practice.

## Rules

- Select exactly five unique numbers from 1–80.
- Server draws twenty unique numbers from 1–80 without replacement.
- Match count is the intersection of the five picks and twenty-number draw.
- Fixed non-cash practice scores: 0–1 matches 0, 2 matches 5, 3 matches 15, 4 matches 30, 5 matches 50.

## Probability

For exactly k matches, favorable draws are C(5,k) × C(75,20-k), out of C(80,20) total unordered draws. The implementation uses overflow-safe integer combination calculations; percentages are presentation-only.

## Integrity and security

- Server-side Fisher–Yates shuffle using PHP random_int.
- Random nonce and SHA-256 commitment are created before picks are submitted.
- Draw and nonce encrypted at rest and withheld until five picks are locked.
- Player identity comes from authenticated Laravel principal.
- Ownership, state version, idempotency key, transactions, row locks, and per-player creation locks.
- Hourly round quota and separate per-minute selection limit.
- Safe audit events do not include hidden draw or nonce.
- Disabled module removes UI and API routes.

## Routes

- GET /keno-stars — player interface.
- GET /keno-stars/probabilities — exact match-count distribution.
- GET /keno-stars/rounds/current — current/latest round and recent history.
- POST /keno-stars/rounds — create and commit a draw.
- GET /keno-stars/rounds/{round} — read owned round.
- POST /keno-stars/rounds/{round}/selection — lock five selected numbers.

## Installation

    composer require gameply/keno-stars
    php artisan vendor:publish --tag=keno-stars-config
    php artisan migrate

PHP 8.3+, Laravel 13.x. Free number-selection practice only; no wagers, cash prizes, wallets, or redeemable points. Manual browser QA and independent security review remain production release gates.
