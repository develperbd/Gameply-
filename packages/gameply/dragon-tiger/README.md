# Gameply Dragon Tiger

Standalone Laravel package for two-card Dragon/Tiger/Tie prediction practice.

## Rules

- One standard 52-card deck; one card each for Dragon and Tiger.
- Compare rank only; suits never break ties.
- 2–10 are numeric, J=11, Q=12, K=13, A=14.
- Player predicts Dragon, Tiger, or Tie before either card is revealed.
- Fixed correct-prediction scores: Dragon 10, Tiger 10, Tie 25. Incorrect predictions score zero.

## Integrity and security

- Server-side Fisher–Yates shuffle using PHP random_int.
- A random nonce and SHA-256 commitment are created before prediction.
- Dragon/Tiger cards, deck, and nonce encrypted at rest and withheld until prediction lock.
- Player identity comes from the authenticated Laravel principal.
- Ownership, state version, idempotency key, transactions, row locks, and per-player creation locks.
- Hourly round quota and separate per-minute prediction limit.
- Safe audit events do not include hidden cards or nonce.
- Disabled module removes UI and API routes.

## Routes

- GET /dragon-tiger — player interface.
- GET /dragon-tiger/rounds/current — current/latest round and recent history.
- POST /dragon-tiger/rounds — create and commit a round.
- GET /dragon-tiger/rounds/{round} — read owned round.
- POST /dragon-tiger/rounds/{round}/prediction — submit Dragon/Tiger/Tie.

## Installation

    composer require gameply/dragon-tiger
    php artisan vendor:publish --tag=dragon-tiger-config
    php artisan migrate

PHP 8.3+, Laravel 13.x. Free practice only; no wagers, cash prizes, wallets, or redeemable points. Manual browser QA and independent security review remain production release gates.
