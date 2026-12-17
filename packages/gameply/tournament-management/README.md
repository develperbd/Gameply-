# Gameply Tournament Management

A standalone Laravel package for tournament creation, registration, capacity control, single-elimination brackets, match scoring, and tournament lifecycle management.

## Standalone installation

This package is designed to work in a compatible Laravel application without Gameply Core.

1. Add the package to your Composer repository or install the release archive according to the release-specific installation guide.
2. Run `composer require gameply/tournament-management`.
3. Publish configuration with `php artisan vendor:publish --tag=tournament-management-config` if customization is needed.
4. Run `php artisan migrate`.
5. Bind participant references to your application's authenticated user IDs through your own authorization layer.

## Current package scope

- Create tournaments with validated schedules and capacity settings.
- Open and close registration through explicit lifecycle transitions.
- Register participants with unique per-tournament references.
- Enforce participant capacity inside a database transaction.
- Start only after the configured minimum participant count is reached.
- Generate a single-elimination bracket with automatic byes.
- Record match scores and validate the declared winner against those scores.
- Advance completed winners through subsequent rounds.
- Complete or cancel tournaments through explicit lifecycle transitions.
- Store package-owned tables using a configurable prefix.

## Bracket workflow

Call `generateSingleEliminationBracket($tournamentId)` after the tournament starts. The package creates all rounds and matches, resolving automatic byes. Record each match with `recordMatchResult($matchId, $scoreOne, $scoreTwo, $winnerParticipantId)`. Tied scores and a declared winner inconsistent with the scores are rejected.

The host application remains responsible for authorizing tournament managers before invoking management operations.

## Security integration

The package intentionally does not expose unauthenticated management routes. The host application must enforce authentication, authorization, participant identity ownership, and CSRF protection in its own controllers/routes. Do not accept a participant reference from an untrusted client without resolving it from the authenticated principal.

## Requirements and compatibility

- PHP 8.3+
- Laravel 13.x
- A Laravel-supported relational database with transaction and foreign-key support

## Important limitations

This package does not yet include round-robin or double-elimination formats, public registration pages, match scheduling UI, dispute handling, ranking/tie-breaker rules, payments, cash prizes, or a frontend dashboard. Those features must be implemented and tested before a marketplace-ready release is declared.

## License

Commercial distribution terms and third-party notices must be finalized for the actual release archive.
