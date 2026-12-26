# Solitaire Classic

Standalone Klondike Solitaire add-on for Laravel 13 / PHP 8.3.

## Current implementation

- Server-side 52-card deck generation and Fisher–Yates shuffle using `random_int`.
- Draw 1 and Draw 3 modes, tableau moves, foundation moves, stock recycle, hints and undo snapshots.
- Authenticated, CSRF-protected routes with ownership checks and per-user rate limits.
- Encrypted game deck, state and initial state at rest.
- Version checks, row locks, idempotency keys, move hashes and snapshot history.
- Stock order and nonce are withheld until the game is resolved.
- No Gameply Core, external game API, Firebase, remote scripts, wagering or wallet integration.

## Install

Require `gameply/solitaire-classic` through the host application's Composer path repository or a private Composer repository. Laravel package discovery registers `Gameply\\SolitaireClassic\\SolitaireClassicServiceProvider`.

Run:

```bash
composer require gameply/solitaire-classic:@dev
php artisan migrate
```

The host must provide authenticated web sessions and a valid Laravel `APP_KEY` because encrypted casts protect private game state.

Set `SOLITAIRE_CLASSIC_ENABLED=false` to disable the game routes. Foundation-to-tableau returns are disabled by default; set `SOLITAIRE_CLASSIC_ALLOW_FOUNDATION_RETURN=true` before creating games to enable this optional rule. The setting is stored per game and remains fixed for that game's replay. Configuration can be published with:

```bash
php artisan vendor:publish --tag=solitaire-classic-config
```

## Routes

- `GET /solitaire-classic`
- `GET /solitaire-classic/games/current`
- `POST /solitaire-classic/games`
- `GET /solitaire-classic/games/{game}`
- `POST /solitaire-classic/games/{game}/actions`
- `GET /solitaire-classic/games/{game}/hint`
- `GET /solitaire-classic/games/{game}/replay` (completed games only)
- `POST /solitaire-classic/games/{game}/restart`
- `POST /solitaire-classic/games/{game}/undo`
- `POST /solitaire-classic/games/{game}/abandon`
- `GET /solitaire-classic/statistics`

## Upgrade and uninstall

For upgrades, deploy the new package version and run `php artisan migrate --force`; migrations are additive and should be backed up before production changes. Removing the Composer package does not remove its tables or player data. If an operator explicitly approves permanent data deletion, back up the database first and run the package migration rollback while the package files are still installed:

```bash
php artisan migrate:rollback --path=packages/gameply/solitaire-classic/database/migrations/2026_12_24_000001_create_solitaire_classic_tables.php --force
composer remove gameply/solitaire-classic
```

Do not run that rollback if player data must be retained.

## Data and privacy

The deck, game state, initial state, nonce, and move transition snapshots are encrypted at rest with Laravel encrypted casts. The browser receives only the stock count and face-down tableau placeholders until completion; hidden card identities and stock order are not sent to the client. Move records also retain transition hashes for replay verification. The SHA-256 commitment proves that the revealed deck matches the deck committed for that game; it does not independently prove that the shuffle was audited or unbiased. Uninstalling the package does not automatically delete game data; remove its tables only after a separately approved backup and data-retention review.

## Release status

This is an in-progress implementation branch, not a production release. Automated tests, clean-host installation, MySQL migration/rollback, browser accessibility, mobile interaction, and independent security review remain release gates.
