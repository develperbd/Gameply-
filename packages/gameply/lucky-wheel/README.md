# Gameply Lucky Wheel

Standalone Laravel package for a configurable weighted spin and non-cash practice points.

## Segments

- 8–24 active segments.
- Stable key, plain-text label, positive integer weight, non-negative practice score, validated hex color, and sort order.
- Segment configuration is snapshotted for every spin; later edits affect only future spins.
- Default migration seeds eight original segments.
- Manager changes require the Laravel Gate ability `lucky-wheel.manage`.

## Integrity and security

- Server-side weighted selection with PHP random_int through an injectable random-number interface.
- Segment snapshot is canonicalized and SHA-256 hashed before the spin.
- Winning segment and nonce are encrypted at rest and hidden until spin resolution.
- Commitment covers spin UUID, nonce, config hash, and winning segment key.
- Player identity comes from authenticated Laravel principal.
- Ownership, idempotency, state version, transactions, row locks, and per-player creation locks.
- Hourly spin quota and separate resolution rate limit.
- Disabled module removes player and manager routes.

## Routes

- GET /lucky-wheel — player wheel.
- GET /lucky-wheel/spins/current — current/latest spin and history.
- POST /lucky-wheel/spins — create and commit a spin.
- POST /lucky-wheel/spins/{spin}/resolve — lock/reveal committed result.
- GET /lucky-wheel/manage — authorized manager configuration UI.
- POST /lucky-wheel/manage/segments — create segment.
- PUT /lucky-wheel/manage/segments/{segment} — update segment.
- PATCH /lucky-wheel/manage/segments/{segment}/status — enable/disable segment.

## Installation

    composer require gameply/lucky-wheel
    php artisan vendor:publish --tag=lucky-wheel-config
    php artisan migrate

Host app must define the `lucky-wheel.manage` Gate ability for authorized managers. PHP 8.3+, Laravel 13.x. Free practice only; no cash prizes, wallets, wagers, or redeemable points.
