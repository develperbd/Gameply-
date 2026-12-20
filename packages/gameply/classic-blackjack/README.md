# Gameply Classic Blackjack

A standalone Laravel package that provides a server-authoritative single-player Blackjack practice game. It can be installed in a compatible Laravel application without requiring Gameply Core.

## V1 rules

- One player versus a dealer using one freshly shuffled 52-card deck per hand.
- Hit, Stand, and Double Challenge.
- Dealer stands on all 17 totals, including soft 17.
- Aces count as 11 unless that would bust, then count as 1.
- Natural Blackjack is an initial two-card 21.
- Split, insurance, surrender, and side bets are not part of v1.
- Practice score only: standard win +100, natural +150, double win +200, push/loss/bust 0.
- Practice points have no monetary value and cannot be purchased, transferred, or redeemed.

## Security

- Card order is shuffled server-side using PHP's cryptographically secure random_int.
- The deck is encrypted at rest and excluded from model serialization.
- The dealer hole card and full deck are withheld from player responses until settlement.
- A SHA-256 commitment is returned before play; the full deck is revealed after settlement for browser verification.
- Player identity comes from the authenticated Laravel principal.
- Hand ownership, state version, allowed action, and idempotency key are checked server-side.
- Database transactions and unique idempotency constraints protect state changes.
- Hand creation and action endpoints are rate-limited.

## Routes

All routes require the host application's authenticated web session and CSRF protection:

- GET /classic-blackjack — player UI.
- GET /classic-blackjack/hands/current — current/latest hand and recent history.
- POST /classic-blackjack/hands — create a hand.
- GET /classic-blackjack/hands/{hand} — read an owned hand.
- POST /classic-blackjack/hands/{hand}/actions — hit, stand, or double challenge.

Action requests require action, idempotency_key, and state_version. The server does not accept client-supplied cards, score, result, deck, or player ID.

## Installation

Install the package with Composer in a compatible Laravel 13 application, publish configuration if needed, and run migrations:

    composer require gameply/classic-blackjack
    php artisan vendor:publish --tag=classic-blackjack-config
    php artisan migrate

The package uses only Laravel components and PHP; it has no external game API, Firebase, hosted game engine, or remote result dependency.

## Compatibility

- PHP 8.3+
- Laravel 13.x
- A Laravel-supported relational database with transactions and foreign-key support

## Current limitations

This is the v1 single-player implementation. Multiplayer, split hands, insurance, tournaments, advanced statistics, and marketplace packaging are outside the current scope. Manual browser accessibility QA and independent security review are required before production release.

## License

Commercial distribution terms and third-party notices must be finalized for the actual release archive.
