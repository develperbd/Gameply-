# Gameply

A modular Laravel platform for 100 original games and independently distributable commercial add-ons.

## Non-negotiable principles

- Custom-developed gameplay, rules, scoring, graphics, and UI.
- No Firebase dependency and no third-party game-runtime APIs.
- Each game is an independently installable, testable module.
- Categories are organizational groupings, not add-ons.
- Commercial add-ons must work independently in supported Laravel applications; Gameply integration is optional.
- No demo, placeholder, or unfinished games in the production catalog.
- Server-authoritative validation for all competitive outcomes.
- Real-money wagering, deposits, withdrawals, and cash prizes remain disabled unless legal, licensing, and payment-provider compliance are separately verified.
- No cPanel deployment until the complete product passes release gates.

## Documentation

- [Requirements](docs/REQUIREMENTS.md)
- [Architecture](docs/ARCHITECTURE.md)
- [Module manifest and validation](docs/MODULE-MANIFEST.md)
- [100-game master list](docs/GAME-MASTER-LIST.md)
- [Development workflow](docs/WORKFLOW.md)
- [Commercial add-on standard](docs/ADDON-STANDARD.md)
- [Commercial add-on catalog](docs/COMMERCIAL-ADDON-CATALOG.md)
- [Quality and security gates](docs/QUALITY-GATES.md)
- [Core authentication](docs/AUTHENTICATION.md)
- [Classic Blackjack specification](docs/games/02-CLASSIC-BLACKJACK-SPEC.md)
- [Baccarat Royale specification](docs/games/03-BACCARAT-ROYALE-SPEC.md)
- [Video Poker specification](docs/games/04-VIDEO-POKER-SPEC.md)
- [Caribbean Poker specification](docs/games/05-CARIBBEAN-POKER-SPEC.md)
- [Three Card Poker specification](docs/games/06-THREE-CARD-POKER-SPEC.md)
- [Sic Bo specification](docs/games/07-SIC-BO-SPEC.md)
- [Dragon Tiger specification](docs/games/08-DRAGON-TIGER-SPEC.md)
- [Keno Stars specification](docs/games/09-KENO-STARS-SPEC.md)
- [Lucky Wheel specification](docs/games/10-LUCKY-WHEEL-SPEC.md)
- [Teen Patti specification](docs/games/11-TEEN-PATTI-SPEC.md)
- [Rummy Arena specification](docs/games/12-RUMMY-ARENA-SPEC.md)

## Delivery status

Core authentication, role/permission checks, audit logging, module metadata registration and validation are integrated. Game 01 (Royal Roulette), Game 02 (Classic Blackjack), Game 03 (Baccarat Royale), and Game 04 (Video Poker) are implemented and merged as standalone Laravel packages. Their CI, MySQL 8.4 integration, and clean-host installation/rollback checks passed. Game 04 passed 162 tests / 454 assertions on SQLite and MySQL 8.4. Manual browser QA and independent security reviews remain before production. Game 05 (Caribbean Poker) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 195 tests / 533 assertions, plus clean-host Laravel 13 install and migration rollback verification. Manual browser QA and independent security review remain before production. Game 06 (Three Card Poker) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 218 tests / 587 assertions, plus clean-host Laravel 13 install and migration rollback verification. Manual browser QA and independent security review remain before production. Game 07 (Sic Bo) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 233 tests / 668 assertions, plus clean-host Laravel 13 install and migration rollback verification. Manual browser QA and independent security review remain before production. Game 08 (Dragon Tiger) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 250 tests / 731 assertions, plus clean-host Laravel 13 install and migration rollback verification. Manual browser QA and independent security review remain before production. Game 09 (Keno Stars) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 265 tests / 791 assertions, plus clean-host Laravel 13 install and migration rollback verification. Manual browser QA and independent security review remain before production. Game 10 (Lucky Wheel) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 280 tests / 851 assertions, plus clean-host Laravel 13 install and migration rollback verification. Manual wheel alignment, manager workflow QA, and independent security review remain before production. Game 11 (Teen Patti) is implemented and merged as a standalone Laravel package; CI passed on PHP 8.3/8.4/8.5 and MySQL 8.4 with 302 tests / 937 assertions, plus clean-host Laravel 13 install, migration rollback/reapply, and route registration. Manual browser QA and independent security review remain before production. Game 12 (Rummy Arena) has its requirements baseline and initial standalone package implementation in progress on its feature branch; full gameplay, CI, and security acceptance are pending. The 100-game catalog remains planned scope, not a claim that all games are implemented. Tournament Management is implemented but not yet marketplace-ready. A game or add-on is production-ready only after standalone installation, security review, automated and integration tests, manual workflow verification, documentation, and release checks pass.
