# Gameply Rummy Arena

Standalone Laravel package for 13-card Indian Rummy practice against one automated opponent.

## Current implementation scope

- Two 52-card decks and four printed jokers (108 physical cards).
- Server-generated deal, wild-rank indicator, open discard pile, and closed stock.
- Secure Fisher–Yates shuffle and SHA-256 pre-round commitment.
- Pure/impure sequence and set candidate grouping, with declaration constraints.
- Deterministic server-side bot, draw/discard actions, stock reshuffle, and fixed non-cash practice scoring.
- Authenticated ownership-aware routes, encrypted hidden state, idempotent actions, state versions, row locks, and audit events.
- Original responsive card table and browser-side commitment verification after resolution.

## Routes

- `GET /rummy-arena`
- `GET /rummy-arena/rounds/current`
- `POST /rummy-arena/rounds`
- `GET /rummy-arena/rounds/{round}`
- `POST /rummy-arena/rounds/{round}/draw`
- `POST /rummy-arena/rounds/{round}/discard`

## Installation

```bash
composer require gameply/rummy-arena
php artisan vendor:publish --tag=rummy-arena-config
php artisan migrate
```

PHP 8.3+ and Laravel 13.x.

## Product boundary

Free practice only. No wagers, deposits, cash prizes, wallets, withdrawals, or redeemable points. No external game API or Firebase dependency.

See `docs/games/12-RUMMY-ARENA-SPEC.md` for the complete requirements and acceptance baseline. Manual browser QA and independent security review remain production release gates.
