# Gameply Caribbean Poker

A standalone Laravel package for five-card Caribbean Stud-style decision practice.

## V1 rules

- One standard 52-card deck; five player cards and five dealer cards per round.
- Exactly one dealer up-card is shown before the player decision.
- Player chooses Continue or Fold exactly once.
- Dealer qualifies with any pair or better, or Ace-King high.
- If the dealer does not qualify, Continue is a successful decision.
- If the dealer qualifies, standard five-card poker ranking and kickers determine the winner.
- Practice score table is configurable and has no monetary or redemption value.

## Security and integrity

- Server-side Fisher–Yates shuffle uses PHP random_int.
- Dealer cards and deck are encrypted at rest.
- Player identity comes from the authenticated Laravel principal.
- The dealer's four hidden cards and full deck are withheld until the decision is locked and the round resolves.
- Decision endpoints validate ownership, state version, decision enum, and idempotency key.
- Transactions, row locks, unique idempotency constraints, and per-player creation locks protect state changes.
- Round creation has a configurable hourly quota; decision requests use a separate per-minute limit.
- Safe audit events do not include hidden cards or deck contents.
- Disabled module state removes the UI and API routes.

## Routes

All routes require an authenticated Laravel web session and CSRF protection:

- GET /caribbean-poker — player interface.
- GET /caribbean-poker/rounds/current — current/latest round and recent history.
- POST /caribbean-poker/rounds — create and deal a round.
- GET /caribbean-poker/rounds/{round} — read an owned round.
- POST /caribbean-poker/rounds/{round}/decision — submit Continue or Fold.

## Installation

    composer require gameply/caribbean-poker
    php artisan vendor:publish --tag=caribbean-poker-config
    php artisan migrate

## Compatibility

- PHP 8.3+
- Laravel 13.x
- Relational database with transaction and foreign-key support

## Release limitations

Single-player v1 only. No wagers, stakes, cash prizes, wallets, withdrawals, or redeemable points. Manual browser QA and independent security review are required before production or marketplace release.

## License

Commercial distribution terms and third-party notices must be finalized for the actual release archive.
