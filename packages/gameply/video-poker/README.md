# Gameply Video Poker

A standalone Laravel package for server-authoritative five-card draw Video Poker practice play.

## V1 rules

- One standard 52-card deck per hand.
- Deal five cards, hold any subset, and draw replacements for the remaining positions.
- Aces are high or low only for A-2-3-4-5 and 10-J-Q-K-A.
- Jacks or Better means a pair of Jacks, Queens, Kings, or Aces.
- Practice score table: Royal Flush 800; Straight Flush 500; Four of a Kind 250; Full House 100; Flush 80; Straight 50; Three of a Kind 25; Two Pair 10; Jacks or Better 5; other hands 0.
- Practice score units have no monetary value and cannot be purchased, transferred, or redeemed.

## Security and integrity

- The deck is shuffled server-side with PHP random_int and encrypted at rest.
- A SHA-256 commitment is returned before the draw; the full deck is revealed only after settlement.
- Player identity is derived from the authenticated Laravel principal.
- Held positions, ownership, state version, and idempotency key are validated server-side.
- Database transactions and unique idempotency constraints prevent duplicate draws.
- Round creation is limited to the configured hourly player quota; draw requests have a separate per-minute abuse limit.
- Per-player creation locks serialize new-round requests and prevent concurrent active hands.
- Disabled module state removes all game routes.
- No Firebase, external game API, remote result service, or hosted game engine.

## Routes

All routes require the host application's authenticated web session and CSRF protection:

- GET /video-poker — player UI.
- GET /video-poker/rounds/current — current/latest round and recent history.
- POST /video-poker/rounds — create a hand and deal five cards.
- GET /video-poker/rounds/{round} — read an owned round.
- POST /video-poker/rounds/{round}/draw — lock held positions and draw replacements.

Draw requests require held_positions, idempotency_key, and state_version. The server never accepts client-supplied cards, deck, hand category, score, or player ID.

## Installation

    composer require gameply/video-poker
    php artisan vendor:publish --tag=video-poker-config
    php artisan migrate

## Compatibility

- PHP 8.3+
- Laravel 13.x
- Laravel-supported relational database with transactions and foreign-key support

## Release limitations

This is a single-player v1. Multiplayer, progressive features, and additional poker variants are excluded. Manual browser accessibility QA and independent security review are required before production.

## License

Commercial distribution terms and third-party notices must be finalized for the actual release archive.
