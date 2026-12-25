# Game 14 — Speed Cards
## Product specification and acceptance criteria

**Module ID:** `gameply.speed-cards`  
**Display name:** Speed Cards  
**Catalog slot:** 14 / 100  
**Category:** Card & Strategy  
**Delivery type:** Standalone Laravel game add-on, with optional Gameply adapter  
**Status:** Specification — implementation not yet started

## 1. Product goal

Create a polished, replayable, skill-based speed card game. The player races a deterministic rules engine and a local opponent to play legal cards as quickly as possible. The game must reward correct decisions and reaction speed, not random client claims. It is a non-cash entertainment game using score points only.

## 2. Core gameplay

- Use a standard 52-card deck, with no jokers.
- Each player receives a face-up play pile and a hand; two shared center piles are the active play targets.
- A card may be played only when its rank is immediately above or below the top rank of either center pile. Ace wraps between King and Two only if the selected ruleset explicitly enables wrap-around; default rules do not wrap.
- Suits do not affect legality in the standard mode.
- Players draw from their own reserve when their hand falls below the configured hand size, while reserve cards remain hidden from the opponent.
- A round ends when a player legally empties their hand and play pile, or when no legal move remains and the reserve is exhausted.
- The server resolves simultaneous submissions by authoritative receipt order and a stable tie-break rule; the browser never decides who won a race.
- Invalid, duplicate, stale-version, or out-of-turn actions do not change the game state.

## 3. Modes and difficulty

- **Classic Sprint:** one human player versus a local rules-driven bot.
- **Time Trial:** solo timed challenge against a fixed, reproducible deck seed.
- **Practice:** slower bot and optional legal-move hints; hints are disabled in competitive scoring.
- Bot difficulty affects decision policy and reaction delay only; it must not alter card legality or secretly manipulate the deck.

## 4. Scoring and progression

- Award score from verified round outcome, remaining cards, elapsed time, and legal-move accuracy.
- Apply a documented score formula on the server and version the formula.
- No cash, wagering, deposits, withdrawals, cash prizes, or redeemable currency.
- Persist best scores and round history only for authenticated players; allow guest practice without persistent personal data.
- Prevent score farming through duplicate submissions, replay, seed reuse where disallowed, and impossible timing.

## 5. State model

The server-owned round state includes:
- round ID, module version, ruleset version, status, and optimistic-lock version;
- deck commitment/seed reference and server-only deck order;
- each player's hand, play pile, and reserve count;
- the two center-pile top cards and their histories;
- active player/turn policy, elapsed-time basis, score inputs, and terminal result;
- idempotency records and audit correlation ID.

Never serialize hidden opponent cards, unrevealed reserve order, secret seed material, or internal bot decision data into the player response.

## 6. User experience and art direction

- Original premium card-table visual identity; do not copy branded or copyrighted card-game artwork.
- High-contrast card faces, clear rank/suit symbols, readable pile counters, and a visible legal-move affordance.
- Responsive landscape-first play surface that remains usable on mobile portrait.
- Animated card movement must respect reduced-motion preferences and never block input or authoritative state refresh.
- Provide sound toggles, animation toggle, rules/help, pause/resume where allowed, and clear win/loss/draw states.
- Provide keyboard-accessible card selection and accessible names for cards and piles.

## 7. Package boundary and commercial distribution

- Deliver as a standalone Composer package that installs in a clean supported Laravel host without Gameply Core.
- Gameply integration must be optional and isolated behind a separate adapter/contract.
- Package owns its routes, services, views/assets, configuration, translations, migrations (only if persistence is enabled), permissions, tests, and docs.
- No Firebase, remote game API, hosted engine, or required third-party runtime service.
- Do not execute uploaded PHP or dynamically load untrusted packages.
- Document supported Laravel/PHP/database versions, install/upgrade/rollback/uninstall behavior, data retention, and licensing.
- Release ZIP must be reproducible and contain no secrets, development artifacts, or unlicensed assets.

## 8. Security and integrity requirements

- Enforce authorization and player ownership on every round and history endpoint.
- Validate every submitted card against the server-owned current state and legal-move rules.
- Use CSRF protection for browser sessions, input validation, output escaping, rate limiting, idempotency keys, and optimistic concurrency.
- Prevent IDOR, mass assignment, replay, stale requests, race conditions, hidden-card disclosure, and client-side score forgery.
- Use a cryptographically secure shuffle where unpredictability is required; use deterministic seeded decks only in explicitly labelled reproducible practice mode.
- Keep audit logs free of secrets and unnecessary personal data.

## 9. Failure and recovery behavior

- A repeated idempotency key returns the latest authoritative round state without replaying an old snapshot.
- A stale version returns a conflict response with the current safe state.
- A timeout or interrupted request must not consume a card twice.
- If persistence fails, the round must not partially advance.
- Reconnect restores the latest authoritative state and never trusts a cached client board.
- Disabled module routes must not expose gameplay or management actions.

## 10. Required implementation deliverables

1. Standalone Composer package skeleton and service provider.
2. Rules engine and deterministic unit-test fixtures.
3. Secure round service with transactions, version checks, idempotency, and server-owned state.
4. Bot decision engine with documented difficulty profiles.
5. Original responsive game UI, card assets, animations, sound controls, and accessibility labels.
6. Player history and best-score persistence, configurable for guest mode.
7. Admin configuration for mode availability, bot profiles, round limits, and scoring formula version.
8. Optional Gameply adapter kept separate from standalone package code.
9. Installation, upgrade, rollback, uninstall, security, and player rules documentation.
10. Reproducible release ZIP and changelog.

## 11. Acceptance test matrix

### Rules and gameplay
- Legal adjacent-rank moves are accepted; all illegal ranks are rejected.
- Ace/King boundary follows the configured wrap rule.
- Empty hand, empty play pile, reserve exhaustion, no-legal-move, and draw states resolve correctly.
- Bot decisions never bypass the rules engine.
- Score formula is deterministic for the same verified event history.

### Security and integrity
- A player cannot read or mutate another player's round.
- Hidden opponent cards and reserve order are never returned by APIs or rendered HTML.
- Replayed, duplicate, stale, out-of-turn, and concurrent actions cannot duplicate a move or roll back state.
- Client-supplied score, winner, elapsed time, and card ownership are ignored or independently verified.
- Rate limits, CSRF, validation, and disabled-module behavior are covered.

### Standalone package
- Fresh install succeeds in a clean supported Laravel application without Gameply Core.
- Migrations run, roll back, and re-run safely.
- Routes, views, assets, config publishing, permissions, and service provider discovery work.
- Optional Gameply adapter tests run separately.
- Upgrade and uninstall/data-retention behavior is documented and tested.

### UI and release
- Complete round can be played on desktop, tablet, and mobile.
- Keyboard operation, focus visibility, screen-reader labels, and reduced-motion behavior are checked.
- Loading, empty, error, reconnect, win, loss, and draw states are present.
- Unit, feature, integration, security, and browser QA pass on the exact release commit.
- Package ZIP inspection, dependency/license review, and clean-host smoke test pass.

## 12. Definition of done

This game is complete only after the implementation PR is merged with all required automated tests, exact-commit CI evidence, standalone clean-host installation, independent security review, responsive browser QA, documentation, and release archive verification. This specification PR alone does not mean the game has been implemented.
