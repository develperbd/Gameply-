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
- [100-game master list](docs/GAME-MASTER-LIST.md)
- [Development workflow](docs/WORKFLOW.md)
- [Commercial add-on standard](docs/ADDON-STANDARD.md)
- [Commercial add-on catalog](docs/COMMERCIAL-ADDON-CATALOG.md)
- [Quality and security gates](docs/QUALITY-GATES.md)

## Delivery status

This repository is in the requirements and architecture foundation phase. The game catalog is a planned scope, not a claim that the games have already been implemented. A game is production-ready only after its implementation, security review, automated tests, manual gameplay verification, documentation, and release checks pass.
