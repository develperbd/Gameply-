# Gameply Sic Bo

Standalone Laravel package for three-dice probability and prediction practice.

## Prediction types

- Big: sum 11–17, excluding triples.
- Small: sum 4–10, excluding triples.
- Exact Total: choose a total from 4–17.
- Any Triple: all three dice show the same face.
- Specific Triple: all three dice show the selected face.
- Specific Pair: exactly two dice show the selected face; a triple is not a pair.

## Integrity and security

- Each die uses server-side PHP random_int(1, 6).
- A random nonce and SHA-256 commitment are created before prediction.
- Dice and nonce are encrypted at rest and withheld until prediction resolution.
- Player identity comes from the authenticated Laravel principal.
- Transactions, row locks, idempotency keys, state versions, and per-player creation locks protect round state.
- Hourly round quota and separate per-minute prediction limit.
- Safe audit events do not include secret dice/nonce.
- Disabled module removes UI and API routes.

## Probability facts

There are 216 equally likely ordered outcomes. Big has 105 outcomes, Small has 105, Any Triple has 6, each Specific Triple has 1, and each Specific Pair has 15. Exact total counts are served from the discrete three-dice distribution.

## Routes

- GET /sic-bo — player interface.
- GET /sic-bo/probabilities — exact probability facts.
- GET /sic-bo/rounds/current — current/latest round and history.
- POST /sic-bo/rounds — create and commit a round.
- GET /sic-bo/rounds/{round} — read owned round.
- POST /sic-bo/rounds/{round}/prediction — submit one prediction.

## Installation

    composer require gameply/sic-bo
    php artisan vendor:publish --tag=sic-bo-config
    php artisan migrate

PHP 8.3+, Laravel 13.x. Free probability practice only; no wagers, cash prizes, wallets, or redeemable points. Manual browser QA and independent security review remain production release gates.
