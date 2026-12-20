# Gameply Baccarat Royale

A standalone Laravel package for a server-authoritative baccarat practice-prediction game.

## Rules

- Eight standard 52-card decks per round (416 cards).
- Ace = 1; 2–9 = face value; 10/J/Q/K = 0.
- Hand totals use modulo 10.
- Natural 8/9 stops all third-card draws.
- Player draws on 0–5 and stands on 6–7.
- Banker follows the standard third-card table, including the Player third-card value conditions.
- Player predicts Player, Banker, or Tie before any cards are dealt.
- Correct Player/Banker prediction: +100 practice score units; correct Tie: +800; incorrect: 0.
- Practice scores are not money, cannot be purchased or transferred, and have no redemption value.

## Security and integrity

- The shoe is shuffled server-side with PHP random_int and encrypted at rest.
- A SHA-256 commitment is published before prediction lock; the full shoe is revealed only after settlement.
- Player identity is derived from the authenticated Laravel principal.
- Prediction lock, state version, ownership, and idempotency are validated server-side.
- Round creation and prediction endpoints are rate-limited.
- Module disabled state removes all game routes.
- No Firebase, external game API, remote result service, or hosted game engine.

## Routes

All routes require the host application's authenticated web session and CSRF protection:

- GET /baccarat-royale — game UI.
- GET /baccarat-royale/rounds/current — current/latest round and recent history.
- POST /baccarat-royale/rounds — create a prediction-open round.
- GET /baccarat-royale/rounds/{round} — read an owned round.
- POST /baccarat-royale/rounds/{round}/prediction — lock prediction, deal, and settle.

Prediction requests require prediction, idempotency_key, and state_version. The server never accepts client-supplied cards, totals, results, score, shoe, or player ID.

## Installation

    composer require gameply/baccarat-royale
    php artisan vendor:publish --tag=baccarat-royale-config
    php artisan migrate

## Compatibility

- PHP 8.3+
- Laravel 13.x
- Laravel-supported relational database with transaction and foreign-key support

## Release limitations

The v1 scope is single-player prediction only. Player/Banker pair side bets, commissions, multiplayer, tournaments, and advanced statistics are excluded. Manual browser accessibility QA and independent security review are required before production.

## License

Commercial distribution terms and third-party notices must be finalized for the actual release archive.
