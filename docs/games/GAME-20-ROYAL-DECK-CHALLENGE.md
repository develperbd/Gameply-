# Game 20 — Royal Deck Challenge
## Product specification and acceptance criteria

**Module ID:** `gameply.royal-deck-challenge`  
**Catalog slot:** 20 / 100  
**Category:** Card & Strategy  
**Delivery:** Standalone commercial Laravel add-on; optional Gameply adapter  
**Status:** Specification only — implementation not started

## Product goal
A premium multi-stage card logic challenge with progressively harder objectives and a persistent verified score.

## Rules and gameplay
Each stage presents a partially revealed tableau, a hand of cards and an explicit objective such as complete a suit run, reach a target sum, or satisfy a rank pattern. Only rule-valid placements count. Stage completion is evaluated by a deterministic server-side validator. Failure consumes a configured attempt; no paid retry or wager exists.

## Modes and progression
Campaign stages, Daily Challenge, and Practice. Objectives and allowed moves are explained before each stage. Difficulty increases through constrained layouts and limited moves, not hidden rule changes.

## Server-authoritative state
The server owns round ID, module/ruleset version, status, state version, random seed/deck commitment where relevant, player-owned items, hidden state, score inputs, timestamps, idempotency records and terminal result. Responses expose only the information required by the current player. The browser is a presentation/input client, never the authority for rules or score.

## UX and art direction
Create original premium visual assets and a distinct visual identity; do not reuse unlicensed branded art. Build responsive desktop/tablet/mobile layouts, readable typography, clear active-state and legal-action cues, motion preferences, keyboard navigation, accessible labels, sound controls where appropriate, and complete loading/empty/error/win/loss/draw states. Provide in-game rules and a tutorial for first-time players.

## Standalone commercial package
- Independent Composer package and service provider; clean supported Laravel host must work without Gameply Core.
- Keep any Gameply adapter in a separately testable optional integration boundary.
- Own routes, services, views/assets, config, translations, permissions, migrations (only when needed), tests and documentation.
- Declare Laravel/PHP/database compatibility and dependency/license notices.
- Document install, upgrade, rollback, uninstall and data-retention behavior; provide reproducible release ZIP.
- No Firebase, external game runtime API, hosted engine, hidden telemetry, arbitrary uploaded PHP execution, or mandatory remote runtime dependency.
- No real-money wager, deposit, withdrawal, cash prize or redeemable currency.

## Security and integrity
Server owns stage definitions, hidden cards, allowed moves, attempt counters and scoring. Validate every placement and completion server-side, protect daily seed integrity, and prevent replay/duplicate claims.
Also enforce authentication/ownership policies, CSRF, input validation, output escaping, rate limiting, idempotency, optimistic concurrency and safe audit logging. Disabled module routes must not expose gameplay. No sensitive seed, opponent hand, future board or private decision data may leak through API, HTML, logs or error messages.

## Failure handling
Repeated idempotency keys return the latest authoritative state; stale versions return a safe conflict response; concurrent requests cannot consume an item twice; persistence failures do not partially advance a round; reconnect restores server state; and migration failure leaves the package recoverable.

## Implementation deliverables
1. Standalone package skeleton, manifest, provider, config and routes.
2. Domain rules engine with exhaustive unit tests and documented edge cases.
3. Transactional game/session service with state versioning, ownership, idempotency and replay protection.
4. Original responsive frontend, art assets, animations and accessibility behavior.
5. Player history/score persistence and admin configuration where appropriate.
6. Optional Gameply adapter, tested separately from standalone behavior.
7. Clean-host installation, upgrade, rollback, uninstall and security documentation.
8. Reproducible release ZIP, changelog and dependency/license inventory.

## Acceptance checklist
- [ ] Every legal and illegal game action has a rules-engine test.
- [ ] Win, loss, draw, timeout, no-move and boundary conditions are covered.
- [ ] Server, not client, validates hidden state, moves, outcome and score.
- [ ] IDOR, replay, duplicate, stale, concurrent, CSRF, rate-limit and disabled-module tests pass.
- [ ] Fresh install works in a clean Laravel app without Gameply Core.
- [ ] Migrations install, rollback and re-run safely; upgrade/uninstall behavior is tested.
- [ ] Desktop, tablet and mobile gameplay QA passes.
- [ ] Keyboard, screen-reader, focus and reduced-motion checks pass.
- [ ] Documentation, license/asset review and release ZIP inspection pass.
- [ ] Required CI and independent security review pass on the exact release commit.

## Definition of done
This document is a specification PR, not an implementation claim. The game is complete only when its separate implementation PR is reviewed, tested, security-checked, clean-host verified, browser-QA verified, documented and merged.
